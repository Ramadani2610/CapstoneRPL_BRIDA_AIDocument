<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceStorage
{
    public const DISK_LOKAL = 'local';

    public const DISK_SUPABASE = 'supabase';

    public static function diskName(): string
    {
        $nama = (string) config('filesystems.evidence_disk', self::DISK_LOKAL);

        return in_array($nama, [self::DISK_LOKAL, self::DISK_SUPABASE], true)
            ? $nama
            : self::DISK_LOKAL;
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function simpan(UploadedFile $berkas, int $submissionId): string
    {
        return $berkas->store('evidences/'.$submissionId, self::diskName());
    }

    public static function ada(string $path): bool
    {
        return self::disk()->exists($path);
    }

    public static function hapus(string $path): void
    {
        self::disk()->delete($path);
    }

    /** @var array<string, string> */
    private const SAFE_INLINE_MIMES = [
        'application/pdf' => 'application/pdf',
        'image/jpeg' => 'image/jpeg',
        'image/png' => 'image/png',
        'video/mp4' => 'video/mp4',
        'video/webm' => 'video/webm',
    ];

    public static function kirim(string $path, string $namaAsli, ?string $mime): StreamedResponse
    {
        $mimeAman = self::SAFE_INLINE_MIMES[strtolower((string) $mime)] ?? null;
        $disposition = $mimeAman !== null ? 'inline' : 'attachment';
        $namaBersih = preg_replace('/[\r\n\x00-\x1F"\\\\\/]+/', '_', basename($namaAsli)) ?: 'berkas';

        return self::disk()->response($path, $namaBersih, [
            'Content-Type' => $mimeAman ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store',
        ], $disposition);
    }

    /**
     * Salinan lokal untuk pemrosesan OCR.
     *
     * @return array{path: string, sementara: bool}|null
     */
    public static function salinanLokal(string $path): ?array
    {
        try {
            $disk = self::disk();
        } catch (\Throwable $e) {
            Log::warning('Disk bukti tidak dapat diakses', ['disk' => self::diskName(), 'pesan' => $e->getMessage()]);

            return null;
        }

        if (self::diskName() === self::DISK_LOKAL) {
            $asli = $disk->path($path);

            return is_file($asli) ? ['path' => $asli, 'sementara' => false] : null;
        }

        try {
            if (! $disk->exists($path)) {
                return null;
            }

            $sumber = $disk->readStream($path);
        } catch (\Throwable $e) {
            Log::warning('Berkas bukti tidak dapat dibaca dari cloud', ['path' => $path, 'pesan' => $e->getMessage()]);

            return null;
        }

        if (! is_resource($sumber)) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'bukti_');
        if ($tmp === false) {
            fclose($sumber);

            return null;
        }

        $tujuan = fopen($tmp, 'wb');
        if ($tujuan === false) {
            fclose($sumber);
            @unlink($tmp);

            return null;
        }

        stream_copy_to_stream($sumber, $tujuan);
        fclose($sumber);
        fclose($tujuan);

        return ['path' => $tmp, 'sementara' => true];
    }
}
