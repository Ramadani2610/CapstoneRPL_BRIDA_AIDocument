<?php

namespace App\Services;

use App\Models\Evidence;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Ekstraksi teks berkas bukti.
 *
 * PDF berlapis teks dibaca dengan pdftotext; PDF pindai dirender dengan pdftoppm
 * lalu di-OCR dengan tesseract. Bila perkakas tidak tersedia, berkas ditandai
 * gagal dan pipeline tetap berjalan.
 */
class OcrService
{
    /**
     * @return array{teks: string|null, status: string, alasan?: string, metode?: string}
     */
    public function ekstrak(Evidence $evidence): array
    {
        $salinan = EvidenceStorage::salinanLokal((string) $evidence->path);

        if ($salinan === null) {
            return ['teks' => null, 'status' => 'gagal', 'alasan' => 'Berkas tidak ada di penyimpanan.'];
        }

        try {
            return match (strtolower((string) $evidence->tipe_file)) {
                'pdf' => $this->dariPdf($salinan['path']),
                'jpg', 'jpeg', 'png' => $this->dariGambar($salinan['path']),
                default => ['teks' => null, 'status' => 'tidak_perlu', 'alasan' => 'Tipe berkas ini tidak di-OCR.'],
            };
        } catch (\Throwable $e) {
            Log::warning('OCR gagal', ['evidence' => $evidence->id, 'pesan' => $e->getMessage()]);

            return ['teks' => null, 'status' => 'gagal', 'alasan' => $e->getMessage()];
        } finally {
            if ($salinan['sementara']) {
                @unlink($salinan['path']);
            }
        }
    }

    /**
     * @return array{teks: string|null, status: string, alasan?: string, metode?: string}
     */
    private function dariPdf(string $path): array
    {
        $maksHalaman = max(1, (int) config('services.ocr.max_halaman', 12));

        $teks = $this->jalankan([
            config('services.ocr.pdftotext', 'pdftotext'),
            '-f', '1',
            '-l', (string) $maksHalaman,
            '-layout',
            $path,
            '-',
        ]);

        if (mb_strlen(trim($teks)) >= (int) config('services.ocr.ambang_teks', 120)) {
            return ['teks' => mb_substr(trim($teks), 0, 100000), 'status' => 'berhasil', 'metode' => 'pdftotext'];
        }

        $dir = $this->tempDir();

        try {
            $prefix = $dir.DIRECTORY_SEPARATOR.'hal';

            $this->jalankan([
                config('services.ocr.pdftoppm', 'pdftoppm'), '-png',
                '-r', (string) (int) config('services.ocr.dpi', 200),
                '-f', '1', '-l', (string) $maksHalaman,
                $path, $prefix,
            ]);

            $halaman = glob($prefix.'-*.png') ?: [];
            sort($halaman);

            $potongan = [];

            foreach ($halaman as $i => $gambar) {
                $potongan[] = "\n=== halaman ".($i + 1)." ===\n".$this->ocrGambar($gambar);
            }

            if ($potongan === []) {
                return ['teks' => null, 'status' => 'gagal', 'alasan' => 'Tidak ada halaman yang bisa dirender.'];
            }

            return ['teks' => mb_substr(trim(implode("\n", $potongan)), 0, 100000), 'status' => 'berhasil', 'metode' => 'pdftoppm+tesseract'];
        } finally {
            $this->bersihkanDir($dir);
        }
    }

    /**
     * @return array{teks: string|null, status: string, alasan?: string, metode?: string}
     */
    private function dariGambar(string $path): array
    {
        $teks = $this->ocrGambar($path);

        return $teks === ''
            ? ['teks' => null, 'status' => 'gagal', 'alasan' => 'OCR tidak menemukan teks.']
            : ['teks' => $teks, 'status' => 'berhasil', 'metode' => 'tesseract'];
    }

    private function ocrGambar(string $path): string
    {
        $perintah = [
            config('services.ocr.tesseract', 'tesseract'),
            $path, 'stdout',
            '-l', (string) config('services.ocr.bahasa', 'ind+eng'),
        ];

        $tessdata = (string) config('services.ocr.tessdata', '');

        if ($tessdata !== '') {
            $perintah[] = '--tessdata-dir';
            $perintah[] = $tessdata;
        }

        return trim($this->jalankan($perintah));
    }

    /**
     * @param  array<int, string>  $perintah
     */
    private function jalankan(array $perintah): string
    {
        try {
            $hasil = Process::timeout(120)->run($perintah);

            return $hasil->successful() ? $this->sanitasiUtf8($hasil->output()) : '';
        } catch (\Throwable $e) {
            Log::warning('Perkakas OCR tidak bisa dipanggil', [
                'perintah' => $perintah[0] ?? '?',
                'pesan' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Byte rusak dari hasil pindai ditolak PostgreSQL UTF8 dan menggagalkan transaksi.
     */
    private function sanitasiUtf8(string $teks): string
    {
        $bersih = mb_convert_encoding($teks, 'UTF-8', 'UTF-8');

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $bersih) ?? '';
    }

    private function tempDir(): string
    {
        $dir = storage_path('app/ocr-tmp/'.uniqid('ocr_', true));
        @mkdir($dir, 0700, true);

        return $dir;
    }

    private function bersihkanDir(string $dir): void
    {
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $isi) {
            @unlink($isi);
        }

        @rmdir($dir);
    }
}
