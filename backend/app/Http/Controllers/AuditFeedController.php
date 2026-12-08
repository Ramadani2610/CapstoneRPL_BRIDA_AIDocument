<?php

namespace App\Http\Controllers;

use App\Models\AiAssessment;
use App\Models\SubmissionStatusHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditFeedController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $batas = min((int) $request->query('per_page', 50), 100);

        $peristiwa = collect();

        SubmissionStatusHistory::with('oleh:id,name,role', 'submission:id,tahun')
            ->orderByDesc('id')
            ->limit($batas)
            ->get()
            ->each(function (SubmissionStatusHistory $h) use ($peristiwa) {
                $peristiwa->push([
                    'id' => 'status-'.$h->id,
                    'waktu' => $h->created_at?->toISOString(),
                    'aktor' => $h->oleh?->name ?? 'Sistem',
                    'jenis_aktor' => $h->oleh?->role ?? 'sistem',
                    'aksi' => $this->labelAksi($h->status_baru),
                    'objek' => $h->submission?->kode ?? ('#'.$h->submission_id),
                    'keterangan' => $h->catatan,
                    'status' => $h->status_baru,
                ]);
            });

        AiAssessment::with('indicator:id,kode,nama', 'submission:id,tahun')
            ->orderByDesc('id')
            ->limit($batas)
            ->get()
            ->each(function (AiAssessment $a) use ($peristiwa) {
                $peristiwa->push([
                    'id' => 'ai-'.$a->id,
                    'waktu' => $a->created_at?->toISOString(),
                    'aktor' => 'SIGAP-AI',
                    'jenis_aktor' => 'ai',
                    'aksi' => 'Analisis AI selesai',
                    'objek' => $a->submission?->kode ?? ('#'.$a->submission_id),
                    'keterangan' => $a->indicator
                        ? sprintf('#%s %s — usulan %d bintang (keyakinan %.0f%%)',
                            $a->indicator->kode, $a->indicator->nama,
                            $a->usulan_bintang, ((float) $a->keyakinan) * 100)
                        : 'Analisis indikator',
                    'status' => 'ai',
                ]);
            });

        $data = $peristiwa
            ->sortByDesc('waktu')
            ->take($batas)
            ->values();

        return response()->json(['data' => $data]);
    }

    private function labelAksi(?string $status): string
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
