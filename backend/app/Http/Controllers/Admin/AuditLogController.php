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
        $query = AuditLog::query()->with('user')->orderByDesc('id');

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->query('aksi'));
        }
        if ($request->filled('dari')) {
            $query->where('created_at', '>=', $request->query('dari'));
        }
        if ($request->filled('sampai')) {
            $query->where('created_at', '<=', $request->query('sampai').' 23:59:59');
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
