<?php

namespace App\Jobs;

use App\Models\AiAssessment;
use App\Models\Evidence;
use App\Models\Submission;
use App\Services\LlmClient;
use App\Services\OcrService;
use App\Services\PhysicalGateService;
use App\Services\QueueInspectionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Gate fisik -> OCR -> LLM (Rubrik IID 2026), satu submission per job.
 *
 * Output selalu berupa usulan di ai_assessments; nilai final tetap milik verifikator.
 * Seluruh proses I/O berat (OCR & panggilan HTTP LLM) dijalankan DI LUAR transaksi DB
 * agar koneksi & row lock PostgreSQL/Supabase tidak tertahan.
 * Re-run mengarsipkan baris lama via `is_latest = false` tanpa menciptakan baris orphan.
 */
class JalankanAnalisisAi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $submissionId) {}

    public function handle(PhysicalGateService $gate, OcrService $ocr, LlmClient $llm): void
    {
        $selesaiPenuh = false;

        try {
            $submission = Submission::with([
                'parameters.indicator.tiers',
                'evidences.indicator',
            ])->findOrFail($this->submissionId);

            $indikatorPertama = $submission->parameters->first()?->indicator_id;
            if ($indikatorPertama === null) {
                throw new \RuntimeException(
                    "Pengajuan #{$submission->id} tidak punya parameter indikator, tidak ada yang dianalisis."
                );
            }

            // Segarkan TTL flag running agar tetap hidup selama eksekusi panjang / retry.
            Cache::put(QueueInspectionService::CACHE_RUNNING_PREFIX.$this->submissionId, true, now()->addMinutes(20));
            QueueInspectionService::tandaiAktif($this->submissionId);

            $this->catatProgres('Gate Fisik', 'Memeriksa format, kelengkapan, tahun dokumen & rancang bangun...', 5);

            $temuan = $gate->evaluasiSemua($submission);
            $temuanKritis = array_values(array_filter(
                $temuan,
                fn (array $t): bool => ($t['tingkat'] ?? 'kritis') === 'kritis'
            ));

            $teksPerIndikator = $this->jalankanOcr($submission, $ocr);

            $totalParams = max(1, $submission->parameters->count());
            $this->catatProgres('Analisis LLM', "Menyiapkan penilaian {$totalParams} indikator dengan rubrik IID {$submission->tahun}...", 45);

            // Bila ini adalah percobaan ulang (attempts > 1) dari job yang sempat terputus,
            // pertahankan hasil LLM yang sudah valid dari percobaan sebelumnya dan hanya arsipkan penuh pada attempt ke-1.
            $adalahRetry = $this->attempts() > 1;
            $sudahSelesaiIds = [];

            if ($adalahRetry) {
                $sudahSelesaiIds = AiAssessment::where('submission_id', $submission->id)
                    ->where('is_latest', true)
                    ->where('mesin', 'llm')
                    ->whereNotNull('usulan_bintang')
                    ->pluck('indicator_id')
                    ->all();

                AiAssessment::where('submission_id', $submission->id)
                    ->where('is_latest', true)
                    ->where('mesin', 'rules')
                    ->update(['is_latest' => false]);
            } else {
                AiAssessment::where('submission_id', $submission->id)
                    ->where('is_latest', true)
                    ->update(['is_latest' => false]);
            }

            AiAssessment::create([
                'submission_id' => $submission->id,
                'indicator_id' => $indikatorPertama,
                'mesin' => 'rules',
                'model' => 'physical-gate',
                'versi_prompt' => 'gate-iid-2026-v2',
                'usulan_bintang' => null,
                'keyakinan' => null,
                'ringkasan' => $temuan === []
                    ? 'Gate fisik IID lolos: format, kelengkapan wajib, rentang tahun, dan rancang bangun terpenuhi.'
                    : count($temuan).' temuan gate fisik ('.count($temuanKritis).' kritis): '.collect($temuan)->pluck('pesan')->take(5)->implode(' · '),
                'keluaran_mentah' => ['temuan' => $temuan],
                'is_latest' => true,
            ]);

            foreach ($submission->parameters->values() as $idx => $param) {
                $kode = $param->indicator?->kode ?? '?';
                $nama = $param->indicator?->nama ?? 'Indikator';
                $persen = 45 + (int) round((($idx + 1) / $totalParams) * 53);

                if (in_array($param->indicator_id, $sudahSelesaiIds, true)) {
                    $this->catatProgres('Analisis LLM', 'Melewati indikator '.($idx + 1)."/{$totalParams} (#{$kode} sudah selesai)", $persen);

                    continue;
                }

                if ($idx > 0 && ! app()->runningUnitTests()) {
                    usleep(350_000);
                }

                $this->catatProgres('Analisis LLM', 'Menilai indikator '.($idx + 1)."/{$totalParams}: #{$kode} {$nama}", $persen);

                if ($adalahRetry) {
                    AiAssessment::where('submission_id', $submission->id)
                        ->where('indicator_id', $param->indicator_id)
                        ->where('is_latest', true)
                        ->update(['is_latest' => false]);
                }

                AiAssessment::create($this->bangunUsulanIndikator($llm, $submission, $param, $teksPerIndikator));
            }

            $this->catatProgres('Selesai', 'Seluruh usulan AI berhasil disimpan.', 100);
            $selesaiPenuh = true;
        } finally {
            // Jangan hapus lock bila job masih akan di-retry oleh worker (mencegah klik ganda saat jeda backoff).
            $akanDiretry = ! $selesaiPenuh
                && $this->job !== null
                && ! $this->job->isDeleted()
                && $this->attempts() < $this->tries;

            if (! $akanDiretry) {
                QueueInspectionService::tandaiSelesai($this->submissionId);
            }
        }
    }

    public function failed(?\Throwable $e = null): void
    {
        QueueInspectionService::tandaiSelesai($this->submissionId);
    }

    private function catatProgres(string $tahap, string $detail, int $persen): void
    {
        Cache::put(
            QueueInspectionService::CACHE_PROGRESS_PREFIX.$this->submissionId,
            [
                'tahap' => $tahap,
                'detail' => $detail,
                'persen' => max(0, min(100, $persen)),
                'diperbarui_pada' => now()->toIso8601String(),
            ],
            now()->addMinutes(15)
        );
    }

    /**
     * OCR hanya untuk berkas yang belum punya teks, supaya hasilnya dipakai ulang.
     *
     * @return array<int, string> teks tergabung per indicator_id
     */
    private function jalankanOcr(Submission $submission, OcrService $ocr): array
    {
        $teks = [];
        $evidences = $submission->evidences->values();
        $total = $evidences->count();

        foreach ($evidences as $idx => $evidence) {
            if ($total > 0) {
                $persen = 10 + (int) round((($idx + 1) / $total) * 35);
                $this->catatProgres('Ekstraksi OCR', 'Membaca berkas '.($idx + 1)."/{$total}: {$evidence->nama_asli}", $persen);
            }

            $hasil = $this->salinanTeks($evidence, $ocr);

            if ($hasil === null || trim($hasil) === '') {
                continue;
            }

            $labelDok = "--- Berkas: {$evidence->nama_asli}"
                .($evidence->tahun_dokumen ? " (Tahun {$evidence->tahun_dokumen})" : '')
                .' ---';

            $teks[$evidence->indicator_id] = trim(
                ($teks[$evidence->indicator_id] ?? '')."\n\n{$labelDok}\n".$hasil
            );
        }

        return $teks;
    }

    private function salinanTeks(Evidence $evidence, OcrService $ocr): ?string
    {
        if (filled($evidence->teks_ocr)) {
            return $evidence->teks_ocr;
        }

        try {
            $hasil = $ocr->ekstrak($evidence);
        } catch (\Throwable $e) {
            Log::warning('OCR dilewati', ['evidence' => $evidence->id, 'pesan' => $e->getMessage()]);

            return null;
        }

        $evidence->forceFill([
            'teks_ocr' => $hasil['teks'],
            'status_ocr' => $hasil['status'],
            'catatan' => $hasil['status'] === 'gagal' ? ($hasil['alasan'] ?? 'Teks dokumen tidak dapat dibaca.') : null,
        ])->save();

        return $hasil['teks'];
    }

    /**
     * Kegagalan satu indikator tidak boleh membatalkan indikator lain.
     *
     * @param  array<int, string>  $teksPerIndikator
     * @return array<string, mixed>
     */
    private function bangunUsulanIndikator(LlmClient $llm, Submission $submission, $param, array $teksPerIndikator): array
    {
        $teks = $teksPerIndikator[$param->indicator_id] ?? null;

        if (! $llm->aktif()) {
            return $this->formatBaris(
                $submission->id,
                $param->indicator_id,
                'placeholder',
                'belum-aktif',
                null,
                null,
                'Menunggu modul AI - verifikator menilai manual.',
            );
        }

        if ($teks === null) {
            return $this->formatBaris(
                $submission->id,
                $param->indicator_id,
                'ocr',
                'tanpa-teks',
                null,
                null,
                'Tidak ada teks bukti yang bisa dibaca untuk indikator ini.',
            );
        }

        $berkasIndikator = $submission->evidences->where('indicator_id', $param->indicator_id);
        $konteksBukti = [
            'judul_inovasi' => $submission->judul,
            'opd_pengusul' => $submission->opd,
            'jumlah_berkas' => $berkasIndikator->count(),
            'tahun_dokumen' => $berkasIndikator->pluck('tahun_dokumen')->filter()->map(fn ($t) => (int) $t)->values()->all(),
            'tipe_file' => $berkasIndikator->pluck('tipe_file')->filter()->map(fn ($t) => strtolower((string) $t))->values()->all(),
        ];

        try {
            $saran = $llm->nilaiKesesuaian(
                $param->indicator,
                $teks,
                $submission->tahun,
                $konteksBukti,
            );
        } catch (\Throwable $e) {
            Log::warning('LLM dilewati', ['indicator' => $param->indicator_id, 'pesan' => $e->getMessage()]);

            return $this->formatBaris(
                $submission->id,
                $param->indicator_id,
                'llm',
                'gagal',
                null,
                null,
                'LLM gagal merespons. Silakan periksa log server atau coba ulang.',
            );
        }

        return $this->formatBaris(
            $submission->id,
            $param->indicator_id,
            'llm',
            (string) ($saran['model'] ?? 'tidak-diketahui'),
            $saran['usulan_bintang'],
            $saran['keyakinan'],
            (string) ($saran['ringkasan'] ?? ''),
            [
                'fakta' => $saran['fakta'] ?? [],
                'catatan_kesenjangan' => $saran['catatan_kesenjangan'] ?? [],
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBaris(
        int $submissionId,
        int $indicatorId,
        string $mesin,
        string $model,
        ?int $bintang,
        ?float $keyakinan,
        string $ringkasan,
        array $mentah = [],
    ): array {
        return [
            'submission_id' => $submissionId,
            'indicator_id' => $indicatorId,
            'mesin' => $mesin,
            'model' => $model,
            'versi_prompt' => $mesin === 'llm' ? LlmClient::PROMPT_VERSION : null,
            'usulan_bintang' => $bintang,
            'keyakinan' => $keyakinan,
            'ringkasan' => $ringkasan,
            'keluaran_mentah' => $mentah ?: null,
            'is_latest' => true,
        ];
    }
}
