<?php

namespace App\Services;

class ScoreCalculator
{
    public function skorIndikator(int $bobot, int $bintang): float
    {
        return (float) ($bobot * $bintang);
    }

    /**
     * @param  array<int, array{bobot: int, bintang: int}>  $keputusan
     */
    public function total(array $keputusan): float
    {
        $total = 0.0;

        foreach ($keputusan as $baris) {
            $total += $this->skorIndikator($baris['bobot'], $baris['bintang']);
        }

        return $total;
    }

    /**
     * @param  array<int, int>  $daftarBobot
     */
    public function maksimum(array $daftarBobot): float
    {
        return (float) (array_sum($daftarBobot) * 3);
    }
}
