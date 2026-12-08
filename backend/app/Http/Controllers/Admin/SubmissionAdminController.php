<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Monitoring of every submission (admin) — across all OPDs.
 */
class SubmissionAdminController extends Controller
{
    /**
     * GET /api/admin/submissions — role: admin
     */
    public function index(Request $request): JsonResponse
    {
        $query = Submission::query()->with('user')->withCount('evidences');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('opd')) {
            $query->where('opd', 'ilike', '%'.$request->query('opd').'%');
        }
        if ($request->filled('tahun')) {
            $query->where('tahun', $request->query('tahun'));
        }
        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('judul', 'ilike', "%{$q}%")->orWhere('opd', 'ilike', "%{$q}%"));
        }

        $data = $query->orderByDesc('updated_at')->paginate(15)->through(fn (Submission $s) => [
            'id' => $s->id,
            'kode' => $s->kode,
            'judul' => $s->judul,
            'opd' => $s->opd,
            'pengaju' => $s->user?->name,
            'status' => $s->status,
            'jumlah_dokumen' => $s->evidences_count,
            'total_skor' => $s->total_skor,
            'predikat' => $s->predikat,
            'diperbarui' => $s->updated_at?->toISOString(),
        ]);

        return response()->json($data);
    }
}
