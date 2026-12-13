<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Audit trail (admin) — the /admin/log-audit page.
 */
class AuditLogController extends Controller
{
    /**
     * GET /api/admin/log-audit — role: admin.
     *
     * Query: ?aksi= · ?dari=YYYY-MM-DD · ?sampai=YYYY-MM-DD · ?page=
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'aksi' => ['nullable', 'string', 'max:20'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        $query = AuditLog::query()->with('user:id,name,role')->orderByDesc('id');

        if (! empty($validated['aksi'])) {
            $query->where('aksi', $validated['aksi']);
        }
        if (! empty($validated['dari'])) {
            $query->where('created_at', '>=', $validated['dari'].' 00:00:00');
        }
        if (! empty($validated['sampai'])) {
            $query->where('created_at', '<=', $validated['sampai'].' 23:59:59');
        }

        $data = $query->paginate(20)->through(fn (AuditLog $l) => [
            'id' => $l->id,
            'waktu' => $l->created_at?->toISOString(),
            'aktor' => $l->user?->name ?? 'Sistem',
            'jenis_aktor' => $l->user?->role ?? 'sistem',
            'aksi' => $l->aksi,
            'entitas' => $l->entitas,
            'entitas_id' => $l->entitas_id,
            'ip' => $l->ip,
        ]);

        return response()->json($data);
    }
}
