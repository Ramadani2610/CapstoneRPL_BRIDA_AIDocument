<?php

namespace App\Jobs;

use App\Models\AiAssessment;
use App\Models\Evidence;
use App\Models\Submission;
use App\Services\LlmClient;
use App\Services\OcrService;
use App\Services\PhysicalGateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Gate fisik -> OCR -> LLM, satu submission per job.
 *
 * Output selalu berupa usulan di ai_assessments; nilai final tetap milik verifikator.
 */
class JalankanAnalisisAi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(public int $submissionId) {}

    public function handle(PhysicalGateService $gate, OcrService $ocr, LlmClient $llm): void
    {
        $submission = Submission::with(['parameters.indicator', 'evidences.indicator'])
            ->findOrFail($this->submissionId);

        $temuan = array_merge(
            $gate->periksaFormat($submission),
            $gate->periksaKelengkapan($submission),
        );

        $teksPerIndikator = $this->jalankanOcr($submission, $ocr);

        DB::transaction(function () use ($submission, $temuan, $teksPerIndikator, $llm) {
            AiAssessment::where('submission_id', $submission->id)->update(['submission_id' => null]);

            $indikatorPertama = $submission->parameters->first()?->indicator_id;
            if ($indikatorPertama === null) {
                throw new \RuntimeException(
                    "Pengajuan #{$submission->id} tidak punya parameter indikator, tidak ada yang dianalisis."
                );
            }

            AiAssessment::create([
                'submission_id' => $submission->id,
                'indicator_id' => $indikatorPertama,
                'mesin' => 'rules',
                'model' => 'physical-gate',
                'versi_prompt' => 'gate-v1',
                'usulan_bintang' => null,
                'keyakinan' => null,
                'ringkasan' => $temuan === []
                    ? 'Gate fisik lolos: format & kelengkapan dasar terpenuhi.'
                    : count($temuan).' temuan gate fisik: '.collect($temuan)->pluck('pesan')->take(5)->implode(' · '),
                'keluaran_mentah' => ['temuan' => $temuan],
            ]);

            foreach ($submission->parameters as $param) {
                $this->nilaiIndikator($llm, $submission->id, $param, $teksPerIndikator);
            }
        });
    }

    /**
     * OCR hanya untuk berkas yang belum punya teks, supaya hasilnya dipakai ulang.
     *
     * @return array<int, string> teks tergabung per indicator_id
     */
    private function jalankanOcr(Submission $submission, OcrService $ocr): array
    {
        $teks = [];

        foreach ($submission->evidences as $evidence) {
            $hasil = $this->salinanTeks($evidence, $ocr);

            if ($hasil === null || trim($hasil) === '') {
                continue;
            }

            $teks[$evidence->indicator_id] = trim(
                ($teks[$evidence->indicator_id] ?? '')."\n\n".$hasil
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
        ])->save();

        return $hasil['teks'];
    }

    /**
     * Kegagalan satu indikator tidak boleh membatalkan indikator lain.
     *
     * @param  array<int, string>  $teksPerIndikator
     */
    private function nilaiIndikator(LlmClient $llm, int $submissionId, $param, array $teksPerIndikator): void
    {
        $teks = $teksPerIndikator[$param->indicator_id] ?? null;

        if (! $llm->aktif()) {
            $this->simpanUsulan($submissionId, $param->indicator_id, 'placeholder', 'belum-aktif', null, null,
                'Menunggu modul AI - verifikator menilai manual.');

            return;
        }

        if ($teks === null) {
            $this->simpanUsulan($submissionId, $param->indicator_id, 'ocr', 'tanpa-teks', null, null,
                'Tidak ada teks bukti yang bisa dibaca untuk indikator ini.');

            return;
        }

        try {
            $saran = $llm->nilaiKesesuaian($param->indicator, $teks);
        } catch (\Throwable $e) {
            Log::warning('LLM dilewati', ['indicator' => $param->indicator_id, 'pesan' => $e->getMessage()]);

            $this->simpanUsulan($submissionId, $param->indicator_id, 'llm', 'gagal', null, null,
                'LLM gagal: '.$e->getMessage());

            return;
        }

        $this->simpanUsulan(
            $submissionId,
            $param->indicator_id,
            'llm',
            (string) ($saran['model'] ?? 'tidak-diketahui'),
            $saran['usulan_bintang'],
            $saran['keyakinan'],
            (string) ($saran['ringkasan'] ?? ''),
            ['fakta' => $saran['fakta'] ?? []],
        );
    }

    private function simpanUsulan(
        int $submissionId,
        int $indicatorId,
        string $mesin,
        string $model,
        ?int $bintang,
        ?float $keyakinan,
        string $ringkasan,
        array $mentah = [],
    ): void {
        AiAssessment::create([
            'submission_id' => $submissionId,
            'indicator_id' => $indicatorId,
            'mesin' => $mesin,
            'model' => $model,
            'versi_prompt' => $mesin === 'llm' ? 'blind-review-v1' : null,
            'usulan_bintang' => $bintang,
            'keyakinan' => $keyakinan,
            'ringkasan' => $ringkasan,
            'keluaran_mentah' => $mentah ?: null,
        ]);
    }
}
