<?php

namespace App\Services;

use App\Models\AiAssessment;
use App\Models\AuditLog;
use App\Models\Submission;
use App\Models\SubmissionStatusHistory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Penggabung feed audit (riwayat status, asesmen AI, dan audit log aksi mutasi).
 *
 * Satu sumber kebenaran untuk VerifikatorController::riwayatAudit() (Blade)
 * dan AuditFeedController::index() (API).
 */
class AuditFeedService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function terbaru(int $limit = 200, bool $sertakanAuditLog = true): Collection
    {
        $peristiwa = collect();
        $perSumber = max(50, min($limit, 150));

        SubmissionStatusHistory::with('oleh:id,name,role', 'submission:id,tahun')
            ->orderByDesc('id')
            ->limit($perSumber)
            ->get()
            ->each(function (SubmissionStatusHistory $h) use ($peristiwa) {
                $peristiwa->push([
                    'id' => 'status-'.$h->id,
                    'waktu' => $h->created_at,
                    'aktor' => $h->oleh?->name ?? 'Sistem',
                    'jenis_aktor' => $h->oleh?->role ?? 'sistem',
                    'aksi' => self::labelAksi($h->status_baru),
                    'objek' => $h->submission
                        ? Submission::formatKode($h->submission_id, $h->submission->tahun)
                        : '#'.$h->submission_id,
                    'keterangan' => $h->catatan,
                ]);
            });

        AiAssessment::with('indicator:id,kode,nama', 'submission:id,tahun')
            ->whereNotNull('submission_id')
            ->orderByDesc('id')
            ->limit($perSumber)
            ->get()
            ->each(function (AiAssessment $a) use ($peristiwa) {
                $keterangan = $this->formatKeteranganAi($a);

                $peristiwa->push([
                    'id' => 'ai-'.$a->id,
                    'waktu' => $a->created_at,
                    'aktor' => 'SIGAP-AI',
                    'jenis_aktor' => 'ai',
                    'aksi' => 'Analisis AI selesai',
                    'objek' => $a->submission
                        ? Submission::formatKode($a->submission_id, $a->submission->tahun)
                        : '#'.$a->submission_id,
                    'keterangan' => $keterangan,
                ]);
            });

        if ($sertakanAuditLog) {
            AuditLog::with('user:id,name,role')
                ->orderByDesc('id')
                ->limit($perSumber)
                ->get()
                ->each(function (AuditLog $l) use ($peristiwa) {
                    $peristiwa->push([
                        'id' => 'log-'.$l->id,
                        'waktu' => $l->created_at,
                        'aktor' => $l->user?->name ?? 'Sistem',
                        'jenis_aktor' => $l->user?->role ?? 'sistem',
                        'aksi' => $l->labelJenis().' ('.strtoupper($l->aksi).')',
                        'objek' => $l->entitas.($l->entitas_id ? ' #'.$l->entitas_id : ''),
                        'keterangan' => null,
                    ]);
                });
        }

        return $peristiwa
            ->sortByDesc('waktu')
            ->take($limit)
            ->values();
    }

    private function formatKeteranganAi(AiAssessment $a): string
    {
        $prefix = $a->indicator
            ? sprintf('#%s %s', $a->indicator->kode, $a->indicator->nama)
            : 'Analisis indikator';

        if ($a->usulan_bintang !== null) {
            return sprintf('%s — usulan %d bintang', $prefix, $a->usulan_bintang);
        }

        return $prefix.' — '.($a->ringkasan ? Str::limit($a->ringkasan, 120) : 'tanpa usulan bintang');
    }

    public static function labelAktor(?string $jenis): string
    {
        return match (strtolower((string) $jenis)) {
            'ai' => 'AI',
            'verifikator' => 'Verifikator',
            'inovator' => 'Inovator',
            'admin' => 'Admin',
            default => 'Sistem',
        };
    }

    public static function labelAksi(?string $status): string
    {
        return match ($status) {
            'draft' => 'Draft dibuat',
            'diajukan' => 'Pengajuan dikirim',
            'diproses' => 'Verifikasi dimulai',
            'direvisi' => 'Diminta perbaikan',
            'diterima' => 'Pengajuan disetujui',
            'ditolak' => 'Pengajuan ditolak',
            default => 'Perubahan status: '.($status ?? '-'),
        };
    }
}
