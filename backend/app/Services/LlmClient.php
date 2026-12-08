<?php

namespace App\Services;

use App\Models\Indicator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LlmClient
{
    public function aktif(): bool
    {
        return (bool) config('services.llm.enabled')
            && filled(config('services.llm.base_url'));
    }

    /**
     * Nilai kesesuaian bukti terhadap satu indikator tanpa info klaim (blind review).
     *
     * @return array{usulan_bintang: int|null, keyakinan: float|null, ringkasan: string, fakta?: array, model: string|null}
     */
    public function nilaiKesesuaian(Indicator $indicator, string $teksBukti): array
    {
        $teksDipakai = mb_strlen($teksBukti) > 24000
            ? mb_substr($teksBukti, 0, 24000)."\n\n[... sebagian teks dipotong agar sesuai batas konteks ...]"
            : $teksBukti;

        $prompt = <<<PROMPT
        Kamu adalah asisten verifikasi dokumen inovasi daerah. Kamu HANYA membaca fakta dari teks bukti.

        INDIKATOR: {$indicator->nama}
        KRITERIA UMUM BINTANG:
        - 3 = bukti kuat, lengkap, dan sesuai indikator
        - 2 = bukti ada tetapi sebagian/tidak lengkap
        - 1 = bukti lemah/minimal

        TEKS BUKTI (hasil OCR, apa adanya):
        """
        {$teksDipakai}
        """

        Jawab LANGSUNG dengan satu objek JSON, tanpa penjelasan, tanpa markdown:
        {"usulan_bintang": 1|2|3|null, "keyakinan": 0.0-1.0, "ringkasan": "alasan singkat bahasa Indonesia", "fakta": ["fakta penting yang kamu temukan"]}
        Kalau bukti tidak relevan/tidak terbaca, isi null dan jelaskan di ringkasan.
        PROMPT;

        $model = config('services.llm.model');

        try {
            $json = null;
            $isi = '';

            // Model reasoning kadang membungkus JSON; percobaan kedua memakai instruksi lebih ketat.
            for ($percobaan = 1; $percobaan <= 2; $percobaan++) {
                $pesan = $percobaan === 1
                    ? $prompt
                    : "Jawab ULANG. Hanya satu objek JSON valid, tanpa kalimat lain, tanpa markdown:\n".
                      '{"usulan_bintang": 1|2|3|null, "keyakinan": 0.0-1.0, "ringkasan": "alasan singkat", "fakta": []}';

                $respons = $this->kirimChat((string) $model, $pesan);

                if (! $respons->successful()) {
                    Log::warning('LLM tidak sukses', ['status' => $respons->status()]);

                    return [
                        'usulan_bintang' => null,
                        'keyakinan' => null,
                        'ringkasan' => 'LLM error: HTTP '.$respons->status(),
                        'model' => $model,
                    ];
                }

                $isi = (string) ($respons->json('choices.0.message.content') ?? '');

                if (trim($isi) === '') {
                    $isi = (string) ($respons->json('choices.0.message.reasoning_content') ?? '');
                }

                $json = $this->ekstrakJson($isi);

                if ($json !== null) {
                    break;
                }
            }

            if ($json === null) {
                return [
                    'usulan_bintang' => null,
                    'keyakinan' => null,
                    'ringkasan' => 'Jawaban LLM tidak bisa dibaca.',
                    'model' => $model,
                    'keluaran_mentah_teks' => mb_substr($isi, 0, 500),
                ];
            }

            return [
                'usulan_bintang' => isset($json['usulan_bintang']) ? (int) $json['usulan_bintang'] : null,
                'keyakinan' => isset($json['keyakinan']) ? (float) $json['keyakinan'] : null,
                'ringkasan' => (string) ($json['ringkasan'] ?? ''),
                'fakta' => $json['fakta'] ?? [],
                'model' => $model,
            ];
        } catch (\Throwable $e) {
            Log::warning('LLM exception', ['pesan' => $e->getMessage()]);

            return [
                'usulan_bintang' => null,
                'keyakinan' => null,
                'ringkasan' => 'LLM tidak dapat dihubungi: '.$e->getMessage(),
                'model' => $model,
            ];
        }
    }

    /**
     * Kirim request chat completions dengan auto-retry + backoff untuk error sementara (429/502/503/504).
     */
    private function kirimChat(string $model, string $pesan): \Illuminate\Http\Client\Response
    {
        $url = rtrim((string) config('services.llm.base_url'), '/').'/chat/completions';
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'Kamu menjawab hanya dengan JSON valid, tanpa markdown.'],
                ['role' => 'user', 'content' => $pesan],
            ],
            'temperature' => 0.1,
            'max_tokens' => 2000,
            'stream' => false,
        ];

        $maksCoba = 4;
        $jedaDetik = [2, 5, 10];
        $respons = null;

        for ($attempt = 1; $attempt <= $maksCoba; $attempt++) {
            try {
                $respons = Http::withToken((string) config('services.llm.api_key'))
                    ->timeout(120)
                    ->acceptJson()
                    ->post($url, $payload);

                if (! in_array($respons->status(), [429, 502, 503, 504], true) || $attempt === $maksCoba) {
                    return $respons;
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                if ($attempt === $maksCoba) {
                    throw $e;
                }
            }

            if (! app()->runningUnitTests()) {
                sleep($jedaDetik[$attempt - 1] ?? 5);
            }
        }

        return $respons;
    }

    private function ekstrakJson(string $teks): ?array
    {
        $awal = strpos($teks, '{');
        $akhir = strrpos($teks, '}');

        if ($awal === false || $akhir === false || $akhir <= $awal) {
            return null;
        }

        $json = json_decode(substr($teks, $awal, $akhir - $awal + 1), true);

        return is_array($json) ? $json : null;
    }
}
