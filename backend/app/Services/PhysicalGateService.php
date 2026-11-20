<?php

namespace App\Services;

use App\Models\Indicator;
use App\Models\Submission;

/**
 * Gate fisik: pemeriksaan deterministik sebelum AI.
 *
 * Berkas lebih banyak dari minimum tetap sah; hanya klaim tanpa bukti yang ditandai.
 * Tahun dokumen kosong tidak dinilai agar tidak memicu false positive.
 */
class PhysicalGateService
{
    /** @var array<string, array<int, string>> */
    private const EKSTENSI = [
        'pdf' => ['pdf'],
        'pdf_atau_gambar' => ['pdf', 'jpg', 'jpeg', 'png'],
        'foto' => ['jpg', 'jpeg', 'png'],
    ];

    /**
     * @return array<int, array{kode: int, jenis: string, pesan: string}>
     */
    public function periksaFormat(Submission $submission): array
    {
        $temuan = [];

        foreach ($submission->evidences as $evidence) {
            $indikator = $evidence->indicator;

            if ($indikator === null) {
                continue;
            }

            $diizinkan = self::EKSTENSI[$indikator->tipe_bukti] ?? [];
            $tipe = strtolower((string) $evidence->tipe_file);

            if ($diizinkan === [] || in_array($tipe, $diizinkan, true)) {
                continue;
            }

            $temuan[] = [
                'kode' => $indikator->kode,
                'jenis' => 'format_salah',
                'pesan' => "Indikator #{$indikator->kode}: berkas \"{$evidence->nama_asli}\" berformat .{$tipe}, seharusnya ".implode('/', $diizinkan).'.',
            ];
        }

        return $temuan;
    }

    /**
     * @return array<int, array{kode: int|null, jenis: string, pesan: string}>
     */
    public function periksaKelengkapan(Submission $submission): array
    {
        $temuan = [];
        $dipilih = $submission->parameters->pluck('indicator_id');

        foreach (Indicator::dalamScope()->where('wajib', true)->get(['id', 'kode', 'nama']) as $indikator) {
            if ($dipilih->contains($indikator->id)) {
                continue;
            }

            $temuan[] = [
                'kode' => $indikator->kode,
                'jenis' => 'wajib_kosong',
                'pesan' => "Indikator WAJIB #{$indikator->kode} ({$indikator->nama}) belum dipilih tingkatnya.",
            ];
        }

        foreach ($submission->parameters as $param) {
            $jumlah = $submission->evidences->where('indicator_id', $param->indicator_id)->count();

            if ($jumlah > 0) {
                continue;
            }

            $kode = $param->indicator?->kode;
            $jenis = $param->bintang_diklaim >= 2 ? 'klaim_tinggi_tanpa_bukti' : 'tanpa_bukti';

            $temuan[] = [
                'kode' => $kode,
                'jenis' => $jenis,
                'pesan' => "Indikator #{$kode}: diklaim bintang {$param->bintang_diklaim} tetapi TIDAK ADA berkas bukti.",
            ];
        }

        return $temuan;
    }
}
