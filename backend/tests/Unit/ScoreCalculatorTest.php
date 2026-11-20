<?php

namespace Tests\Unit;

use App\Services\ScoreCalculator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScoreCalculatorTest extends TestCase
{
    /** Bobot 20 indikator penuh, total 37. */
    private const BOBOT_PENUH = [3, 2, 2, 1, 2, 1, 1, 1, 1, 1, 1, 2, 2, 3, 2, 3, 2, 1, 2, 4];

    /** Bobot 19 indikator dalam scope tanpa video, total 33. */
    private const BOBOT_DALAM_SCOPE = [3, 2, 2, 1, 2, 1, 1, 1, 1, 1, 1, 2, 2, 3, 2, 3, 2, 1, 2];

    private ScoreCalculator $kalkulator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kalkulator = new ScoreCalculator();
    }

    #[Test]
    public function skor_indikator_adalah_bobot_kali_bintang(): void
    {
        $this->assertSame(3.0, $this->kalkulator->skorIndikator(1, 3));
        $this->assertSame(6.0, $this->kalkulator->skorIndikator(2, 3));
        $this->assertSame(12.0, $this->kalkulator->skorIndikator(4, 3));
        $this->assertSame(1.0, $this->kalkulator->skorIndikator(1, 1));
    }

    #[Test]
    public function total_adalah_jumlah_semua_baris(): void
    {
        $keputusan = [
            ['bobot' => 3, 'bintang' => 3],
            ['bobot' => 2, 'bintang' => 2],
            ['bobot' => 1, 'bintang' => 1],
        ];

        $this->assertSame(14.0, $this->kalkulator->total($keputusan));
    }

    #[Test]
    public function maksimum_20_indikator_adalah_111(): void
    {
        $this->assertSame(37, array_sum(self::BOBOT_PENUH));
        $this->assertSame(111.0, $this->kalkulator->maksimum(self::BOBOT_PENUH));
    }

    #[Test]
    public function maksimum_19_indikator_dalam_scope_adalah_99(): void
    {
        $this->assertSame(33, array_sum(self::BOBOT_DALAM_SCOPE));
        $this->assertSame(99.0, $this->kalkulator->maksimum(self::BOBOT_DALAM_SCOPE));
    }

    #[Test]
    public function semua_keputusan_sempurna_sama_dengan_111(): void
    {
        $keputusan = array_map(
            fn (int $bobot) => ['bobot' => $bobot, 'bintang' => 3],
            self::BOBOT_PENUH,
        );

        $this->assertSame(111.0, $this->kalkulator->total($keputusan));
    }
}
