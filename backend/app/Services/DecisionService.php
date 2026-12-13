<?php

namespace App\Services;

use App\Exceptions\IndikatorTidakTerdaftar;
use App\Exceptions\StatusTidakSesuai;
use App\Models\AiAssessment;
use App\Models\Indicator;
use App\Models\PredicateThreshold;
use App\Models\Submission;
use App\Models\SubmissionStatusHistory;
use App\Models\VerificatorDecision;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan verifikator (human-in-the-loop): satu sumber kebenaran yang
 * dipakai API (DecisionController) dan web Blade (VerifikatorController).
 *
 * Alur: validasi indikator -> simpan VerificatorDecision -> hitung total
 * dari DB (bukan payload, karena keputusan bisa lintas request) ->
 * tetapkan status/predikat -> catat riwayat.
 */
class DecisionService
{
    public function __construct(private ScoreCalculator $calculator) {}

    /**
     * Status yang masih boleh diproses (analisis AI baru / minta revisi).
     */
    public static function statusBolehDiputuskan(): array
    {
        return [Submission::STATUS_DIAJUKAN, Submission::STATUS_DIPROSES];
    }

    /**
     * Status yang keputusan finalnya boleh diubah verifikator (HITL):
     * termasuk diterima, agar nilai bintang dapat dikoreksi pasca penetapan.
     */
    public static function statusBolehDiubah(): array
    {
        return [Submission::STATUS_DIAJUKAN, Submission::STATUS_DIPROSES, Submission::STATUS_DITERIMA];
    }

    /**
     * Simpan keputusan final per indikator dan tetapkan status pengajuan.
     *
     * @param  array<int, array{indicator_kode: int, bintang_final: int, catatan?: ?string}>  $keputusan
     * @return array{total: float, predikat: ?string, status: string, lengkap: bool}
     *
     * @throws IndikatorTidakTerdaftar
     * @throws StatusTidakSesuai
     */
    public function simpanKeputusan(
        Submission $submission,
        array $keputusan,
        int $userId,
    ): array {
        return DB::transaction(function () use ($submission, $keputusan, $userId): array {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            $this->pastikanBolehDiubah($locked);

            $diklaim = $locked->parameters()->pluck('indicator_id');
            $kodes = collect($keputusan)->pluck('indicator_kode')->unique()->values();
            $indikatorMap = Indicator::whereIn('kode', $kodes)->get()->keyBy('kode');

            foreach ($keputusan as $baris) {
                $kode = (int) $baris['indicator_kode'];
                $indikator = $indikatorMap->get($kode);

                if ($indikator === null || ! $indikator->dalam_scope || ! $diklaim->contains($indikator->id)) {
                    throw new IndikatorTidakTerdaftar(
                        "Indikator #{$kode} tidak termasuk dalam pengajuan ini."
                    );
                }

                // Form web mengirim angka sebagai string; normalisasi ke int
                // agar perbandingan ketat dengan usulan AI (cast integer) valid.
                $bintangFinal = (int) $baris['bintang_final'];

                // Ambil usulan AI terbaru yang benar-benar memberi bintang (row rules/
                // ocr-tanpa-teks punya bintang null dan tak boleh dipakai bandingkan).
                $usulanAi = AiAssessment::where('submission_id', $locked->id)
                    ->where('indicator_id', $indikator->id)
                    ->terbaru()
                    ->whereNotNull('usulan_bintang')
                    ->orderByDesc('id')
                    ->first();

                $skor = $this->calculator->skorIndikator($indikator->bobot, $bintangFinal);

                VerificatorDecision::updateOrCreate(
                    ['submission_id' => $locked->id, 'indicator_id' => $indikator->id],
                    [
                        'ai_assessment_id' => $usulanAi?->id,
                        'bobot_saat_itu' => $indikator->bobot,
                        'bintang_final' => $bintangFinal,
                        'skor' => $skor,
                        'sesuai_rekomendasi_ai' => $usulanAi && $usulanAi->usulan_bintang === $bintangFinal,
                        'catatan' => $baris['catatan'] ?? null,
                        'diputuskan_oleh' => $userId,
                        'diputuskan_pada' => now(),
                    ],
                );
            }

            // Hanya hitung keputusan milik indikator yang aktif diklaim agar keputusan
            // yatim dari revisi sebelumnya tidak menggelembungkan total skor.
            $keputusanAktif = $locked->decisions()->whereIn('indicator_id', $diklaim);
            $jumlahKeputusan = (clone $keputusanAktif)->count();
            $total = (float) $keputusanAktif->sum('skor');

            // Ambang predikat yang tidak cocok tidak menggagalkan keputusan.
            $predikat = PredicateThreshold::where('tahun', $locked->tahun)
                ->where('skor_min', '<=', $total)
                ->where('skor_max', '>=', $total)
                ->orderByDesc('skor_min')
                ->value('nama_predikat');

            $lama = $locked->status;
            $jumlahParam = $diklaim->count();
            $semuaDiputuskan = $jumlahParam > 0 && $jumlahKeputusan >= $jumlahParam;
            $statusBaru = $semuaDiputuskan ? Submission::STATUS_DITERIMA : Submission::STATUS_DIPROSES;

            $locked->update([
                'status' => $statusBaru,
                'total_skor' => $total,
                'predikat' => $predikat,
                'decided_at' => $semuaDiputuskan ? now() : null,
                'verifikator_id' => $userId,
            ]);

            SubmissionStatusHistory::create([
                'submission_id' => $locked->id,
                'status_lama' => $lama,
                'status_baru' => $statusBaru,
                'oleh_user_id' => $userId,
                'catatan' => $semuaDiputuskan
                    ? ($lama === Submission::STATUS_DITERIMA
                        ? 'Koreksi keputusan verifikator. Total skor '.number_format($total, 2, ',', '.').'.'
                        : 'Keputusan verifikator lengkap. Total skor '.number_format($total, 2, ',', '.').'.')
                    : "Keputusan sebagian ({$jumlahKeputusan}/{$jumlahParam} indikator). Pengajuan masih diproses.",
            ]);

            return [
                'total' => $total,
                'predikat' => $locked->predikat,
                'status' => $locked->status,
                'lengkap' => $locked->status === Submission::STATUS_DITERIMA,
            ];
        });
    }

    /**
     * Minta revisi dokumen dari inovator.
     *
     * @throws StatusTidakSesuai
     */
    public function mintaRevisi(Submission $submission, string $catatan, int $userId): void
    {
        DB::transaction(function () use ($submission, $catatan, $userId): void {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            $this->pastikanBolehDiputuskan($locked);

            $lama = $locked->status;
            $locked->update([
                'status' => Submission::STATUS_DIREVISI,
                'catatan_revisi' => $catatan,
                'verifikator_id' => $userId,
            ]);

            SubmissionStatusHistory::create([
                'submission_id' => $locked->id,
                'status_lama' => $lama,
                'status_baru' => Submission::STATUS_DIREVISI,
                'oleh_user_id' => $userId,
                'catatan' => $catatan,
            ]);
        });
    }

    /**
     * Tolak pengajuan secara final dengan alasan tercatat di riwayat status.
     *
     * @throws StatusTidakSesuai
     */
    public function tolak(Submission $submission, string $catatan, int $userId): void
    {
        DB::transaction(function () use ($submission, $catatan, $userId): void {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            $this->pastikanBolehDiputuskan($locked);

            $lama = $locked->status;
            $locked->update([
                'status' => Submission::STATUS_DITOLAK,
                'catatan_revisi' => $catatan,
                'verifikator_id' => $userId,
                'decided_at' => now(),
            ]);

            SubmissionStatusHistory::create([
                'submission_id' => $locked->id,
                'status_lama' => $lama,
                'status_baru' => Submission::STATUS_DITOLAK,
                'oleh_user_id' => $userId,
                'catatan' => $catatan,
            ]);
        });
    }

    /**
     * @throws StatusTidakSesuai
     */
    private function pastikanBolehDiputuskan(Submission $submission): void
    {
        if (! in_array($submission->status, self::statusBolehDiputuskan(), true)) {
            throw new StatusTidakSesuai(
                'Keputusan hanya dapat dibuat untuk pengajuan yang sedang dalam proses.'
            );
        }
    }

    /**
     * @throws StatusTidakSesuai
     */
    private function pastikanBolehDiubah(Submission $submission): void
    {
        if (! in_array($submission->status, self::statusBolehDiubah(), true)) {
            throw new StatusTidakSesuai(
                'Keputusan hanya dapat diubah untuk pengajuan yang sedang diproses atau sudah diterima.'
            );
        }
    }
}
