<?php

namespace App\Services;

use App\Models\AiAssessment;
use Illuminate\Support\Collection;

/**
 * Ringkasan rekomendasi AI tingkat pengajuan yang dipakai bersama oleh
 * VerifikatorController (Blade) dan QueueController (API) agar logika penilaian
 * gabungan (rata-rata bintang + rata-rata keyakinan) selalu konsisten.
 */
class AiRecommendationSummary
{
    /**
     * @param  Collection<int, AiAssessment>  $assessments
     * @return array{type: string, label: string, score: int, rata_bintang: float|null}|null
     */
    public static function ringkas(Collection $assessments): ?array
    {
        $kandidat = $assessments->where('mesin', '!=', 'rules');
        if ($kandidat->isEmpty()) {
            return null;
        }

        $bernilai = $kandidat->filter(fn (AiAssessment $a) => $a->keyakinan !== null);

        if ($bernilai->isEmpty()) {
            return [
                'type' => 'keyakinan_rendah',
                'label' => 'Saran AI: Perlu Tinjauan',
                'score' => 0,
                'rata_bintang' => null,
            ];
        }

        $rataKeyakinan = (float) $bernilai->avg('keyakinan');
        $persen = $rataKeyakinan <= 1 ? (int) round($rataKeyakinan * 100) : (int) round($rataKeyakinan);

        $berbintang = $kandidat->filter(fn (AiAssessment $a) => $a->usulan_bintang !== null);
        $rataBintang = $berbintang->isNotEmpty() ? round((float) $berbintang->avg('usulan_bintang'), 1) : null;

        if ($rataBintang === null) {
            return [
                'type' => 'keyakinan_rendah',
                'label' => 'Saran AI: Perlu Tinjauan',
                'score' => $persen,
                'rata_bintang' => null,
            ];
        }

        if ($persen >= 80 && $rataBintang >= 2.0) {
            return [
                'type' => 'lolos',
                'label' => 'Saran AI: Lolos',
                'score' => $persen,
                'rata_bintang' => $rataBintang,
            ];
        }

        if ($persen >= 80 && $rataBintang < 2.0) {
            return [
                'type' => 'bukti_lemah',
                'label' => 'Saran AI: Bukti Lemah',
                'score' => $persen,
                'rata_bintang' => $rataBintang,
            ];
        }

        return [
            'type' => 'keyakinan_rendah',
            'label' => 'Saran AI: Keyakinan Rendah',
            'score' => $persen,
            'rata_bintang' => $rataBintang,
        ];
    }
}
