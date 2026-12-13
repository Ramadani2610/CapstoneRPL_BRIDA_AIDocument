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
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'max:30'],
            'opd' => ['nullable', 'string', 'max:255'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Submission::query()->with('user:id,name')->withCount('evidences');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (! empty($validated['opd'])) {
            $opd = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($validated['opd']));
            $query->whereRaw('LOWER(opd) LIKE ?', ["%{$opd}%"]);
        }
        if (! empty($validated['tahun'])) {
            $query->where('tahun', (int) $validated['tahun']);
        }
        if (! empty($validated['q'])) {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($validated['q']));
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->whereRaw('LOWER(judul) LIKE ?', [$like])
                ->orWhereRaw('LOWER(opd) LIKE ?', [$like]));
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
