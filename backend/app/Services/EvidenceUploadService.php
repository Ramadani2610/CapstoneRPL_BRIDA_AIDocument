<?php

namespace App\Services;

use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\Submission;
use App\Models\SubmissionParameter;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Validasi dan penyimpanan berkas bukti — dipakai bersama oleh Web (Blade) dan API.
 *
 * Mencegah Stored XSS dengan memvalidasi ekstensi + MIME server-side (finfo)
 * dan tidak pernah menyimpan getClientMimeType() dari header klien.
 */
class EvidenceUploadService
{
    /** @var array<string, array<int, string>> */
    public const EKSTENSI_PER_TIPE = [
        'pdf' => ['pdf'],
        'pdf_atau_gambar' => ['pdf', 'jpg', 'jpeg', 'png'],
        'foto' => ['jpg', 'jpeg', 'png'],
        'gambar' => ['jpg', 'jpeg', 'png'],
        'video' => ['mp4', 'mov', 'webm'],
    ];

    /** @var array<string, array<int, string>> */
    public const MIME_PER_EKSTENSI = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'mp4' => ['video/mp4'],
        'mov' => ['video/quicktime'],
        'webm' => ['video/webm'],
    ];

    /** @var array<string, string> */
    public const MIME_KANONIK = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'mp4' => 'video/mp4',
        'mov' => 'video/quicktime',
        'webm' => 'video/webm',
    ];

    /**
     * @return array<int, string>
     */
    public static function ekstensiUntuk(string $tipeBukti): array
    {
        return self::EKSTENSI_PER_TIPE[$tipeBukti] ?? [];
    }

    public static function acceptHtmlUntuk(string $tipeBukti): string
    {
        $ekstensi = self::ekstensiUntuk($tipeBukti);

        return implode(',', array_map(fn (string $e) => '.'.$e, $ekstensi));
    }

    public function simpan(
        Submission $submission,
        Indicator $indikator,
        UploadedFile $file,
        ?int $tahunDokumen = null,
        bool $wajibPilihTier = true,
    ): Evidence {
        if (! $indikator->dalam_scope) {
            throw ValidationException::withMessages([
                'indicator_id' => ['Indikator ini di luar cakupan sistem.'],
            ]);
        }

        $ekstensi = strtolower($file->getClientOriginalExtension());
        $diizinkan = self::ekstensiUntuk((string) $indikator->tipe_bukti);

        if ($diizinkan === [] || ! in_array($ekstensi, $diizinkan, true)) {
            throw ValidationException::withMessages([
                'file' => ["Format berkas .{$ekstensi} tidak diterima untuk indikator {$indikator->nama}. Format yang diterima: ".implode(', ', $diizinkan).'.'],
            ]);
        }

        // Validasi MIME server-side (getMimeType memakai finfo pada file nyata,
        // atau MIME yang dideklarasikan pada UploadedFile::fake() saat pengujian).
        $mimeTerdeteksi = strtolower((string) $file->getMimeType());
        $mimeDiizinkan = self::MIME_PER_EKSTENSI[$ekstensi] ?? [];

        if (! in_array($mimeTerdeteksi, $mimeDiizinkan, true)) {
            throw ValidationException::withMessages([
                'file' => ["Isi berkas tidak cocok dengan format .{$ekstensi} yang diizinkan."],
            ]);
        }

        // Pemeriksaan magic bytes tambahan untuk berkas nyata tidak kosong.
        $this->verifikasiMagicBytes($file, $ekstensi);

        $param = SubmissionParameter::where('submission_id', $submission->id)
            ->where('indicator_id', $indikator->id)
            ->first();

        if ($wajibPilihTier && ! $param) {
            throw ValidationException::withMessages([
                'indicator_kode' => ["Pilih tingkat untuk indikator #{$indikator->kode} dulu sebelum mengunggah berkas."],
            ]);
        }

        $path = EvidenceStorage::simpan($file, $submission->id);
        $namaAsli = $this->bersihkanNamaBerkas($file->getClientOriginalName(), $ekstensi);

        return Evidence::create([
            'submission_id' => $submission->id,
            'indicator_id' => $indikator->id,
            'submission_parameter_id' => $param?->id,
            'nama_asli' => $namaAsli,
            'path' => $path,
            'tipe_file' => $ekstensi,
            'mime' => self::MIME_KANONIK[$ekstensi],
            'ukuran' => $file->getSize() ?: 0,
            'tahun_dokumen' => $tahunDokumen,
            'status_ocr' => 'belum',
            'uploaded_at' => now(),
        ]);
    }

    private function verifikasiMagicBytes(UploadedFile $file, string $ekstensi): void
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            return;
        }

        $ukuran = filesize($realPath);
        // UploadedFile::fake()->create() menghasilkan file 0-byte di lingkungan test.
        if ($ukuran === false || $ukuran === 0) {
            return;
        }

        $header = file_get_contents($realPath, false, null, 0, 12);
        if ($header === false || $header === '') {
            return;
        }

        $valid = match ($ekstensi) {
            'pdf' => str_starts_with($header, '%PDF-'),
            'jpg', 'jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            'png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            'mp4', 'mov' => strlen($header) >= 8 && substr($header, 4, 4) === 'ftyp',
            'webm' => str_starts_with($header, "\x1A\x45\xDF\xA3"),
            default => false,
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                'file' => ["Konten berkas tidak valid untuk format .{$ekstensi}."],
            ]);
        }
    }

    private function bersihkanNamaBerkas(string $nama, string $ekstensi): string
    {
        $nama = basename(str_replace('\\', '/', $nama));
        $nama = preg_replace('/[\r\n\x00-\x1F"]+/', '', $nama) ?? '';
        $nama = trim($nama);

        return $nama !== '' ? mb_substr($nama, 0, 200) : 'bukti.'.$ekstensi;
    }
}
