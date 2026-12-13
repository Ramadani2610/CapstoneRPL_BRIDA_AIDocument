<?php

namespace App\Services;

use App\Models\Indicator;
use App\Models\Submission;

/**
 * Gate fisik: pemeriksaan deterministik sebelum AI berdasarkan pedoman IID 2026.
 *
 * Berkas lebih banyak dari minimum tetap sah; hanya klaim tanpa bukti, format salah,
 * dokumen di luar jendela kematangan 2 tahun (T-2..T-0), dan panjang Rancang Bangun
 * (<300 kata sesuai pedoman Kemendagri IID) yang ditandai.
 */
class PhysicalGateService
{
    public const MIN_KATA_RANCANG_BANGUN = 300;

    /**
     * Jalankan seluruh pemeriksaan gate fisik untuk satu submission.
     *
     * @return array<int, array{kode: int|null, jenis: string, tingkat: string, pesan: string}>
     */
    public function evaluasiSemua(Submission $submission): array
    {
        return array_merge(
            $this->periksaFormat($submission),
            $this->periksaKelengkapan($submission),
            $this->periksaTahunDokumen($submission),
            $this->periksaRancangBangun($submission),
        );
    }

    /**
     * @return array<int, array{kode: int, jenis: string, tingkat: string, pesan: string}>
     */
    public function periksaFormat(Submission $submission): array
    {
        $temuan = [];

        foreach ($submission->evidences as $evidence) {
            $indikator = $evidence->indicator;

            if ($indikator === null) {
                continue;
            }

            $diizinkan = EvidenceUploadService::ekstensiUntuk((string) $indikator->tipe_bukti);
            $tipe = strtolower((string) $evidence->tipe_file);

            if ($diizinkan === [] || in_array($tipe, $diizinkan, true)) {
                continue;
            }

            $temuan[] = [
                'kode' => $indikator->kode,
                'jenis' => 'format_salah',
                'tingkat' => 'kritis',
                'pesan' => "Indikator #{$indikator->kode}: berkas \"{$evidence->nama_asli}\" berformat .{$tipe}, seharusnya ".implode('/', $diizinkan).'.',
            ];
        }

        return $temuan;
    }

    /**
     * @return array<int, array{kode: int|null, jenis: string, tingkat: string, pesan: string}>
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
                'tingkat' => 'kritis',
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
                'tingkat' => 'kritis',
                'pesan' => "Indikator #{$kode}: diklaim bintang {$param->bintang_diklaim} tetapi TIDAK ADA berkas bukti.",
            ];
        }

        return $temuan;
    }

    /**
     * Validasi tahun dokumen terhadap jendela kematangan IID (T-2 s.d. T-0).
     * Tahun dokumen kosong tidak ditandai agar tidak memicu false positive.
     *
     * @return array<int, array{kode: int, jenis: string, tingkat: string, pesan: string}>
     */
    public function periksaTahunDokumen(Submission $submission): array
    {
        $temuan = [];
        $tahunPengajuan = (int) $submission->tahun;
        $batasBawah = $tahunPengajuan - 2;

        foreach ($submission->evidences as $evidence) {
            if ($evidence->tahun_dokumen === null || $evidence->indicator === null) {
                continue;
            }

            $tahunDok = (int) $evidence->tahun_dokumen;
            $kode = $evidence->indicator->kode;

            if ($tahunDok > $tahunPengajuan) {
                $temuan[] = [
                    'kode' => $kode,
                    'jenis' => 'tahun_dokumen_tidak_valid',
                    'tingkat' => 'peringatan',
                    'pesan' => "Indikator #{$kode}: tahun dokumen \"{$evidence->nama_asli}\" ({$tahunDok}) melebihi tahun pengajuan ({$tahunPengajuan}).",
                ];
            } elseif ($tahunDok < $batasBawah) {
                $temuan[] = [
                    'kode' => $kode,
                    'jenis' => 'tahun_dokumen_kedaluwarsa',
                    'tingkat' => 'peringatan',
                    'pesan' => "Indikator #{$kode}: dokumen \"{$evidence->nama_asli}\" bertahun {$tahunDok} di luar rentang kematangan 2 tahun ({$batasBawah}-{$tahunPengajuan}).",
                ];
            }
        }

        return $temuan;
    }

    /**
     * Peringatan informatif sesuai pedoman IID: Rancang Bangun minimal 300 kata.
     *
     * @return array<int, array{kode: null, jenis: string, tingkat: string, pesan: string}>
     */
    public function periksaRancangBangun(Submission $submission): array
    {
        $teks = trim((string) $submission->deskripsi);
        $jumlahKata = self::hitungKata($teks);

        if ($jumlahKata >= self::MIN_KATA_RANCANG_BANGUN) {
            return [];
        }

        return [[
            'kode' => null,
            'jenis' => 'rancang_bangun_pendek',
            'tingkat' => 'peringatan',
            'pesan' => "Rancang bangun/deskripsi inovasi baru {$jumlahKata} kata (pedoman IID menyarankan minimal ".self::MIN_KATA_RANCANG_BANGUN.' kata mencakup dasar hukum, permasalahan, isu strategis, metode pembaharuan, keunggulan, dan tahapan).',
        ]];
    }

    public static function hitungKata(string $teks): int
    {
        $bersih = trim(preg_replace('/\s+/u', ' ', strip_tags($teks)) ?? '');
        if ($bersih === '') {
            return 0;
        }

        return count(explode(' ', $bersih));
    }
}
