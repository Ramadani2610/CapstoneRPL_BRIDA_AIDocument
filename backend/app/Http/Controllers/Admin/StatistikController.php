<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Aggregate counts for the admin dashboard. Read-only. */
class StatistikController extends Controller
{
    /**
     * GET /api/admin/dashboard — role: admin
     */
    public function dashboard(Request $request): JsonResponse
    {
        $total = Submission::count();

        $perStatus = Submission::select('status', DB::raw('count(*) as jumlah'))
            ->groupBy('status')->pluck('jumlah', 'status');

        // Submissions per month for the last 6 months
        $grafik = Submission::select(
            DB::raw("to_char(created_at, 'YYYY-MM') as bulan"),
            DB::raw('count(*) as jumlah'),
        )
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->groupBy(DB::raw("to_char(created_at, 'YYYY-MM')"))
            ->orderBy('bulan')
            ->get();

        $pengguna = User::select('role', DB::raw('count(*) as jumlah'))
            ->groupBy('role')->pluck('jumlah', 'role');

        return response()->json([
            'inovasi' => [
                'total' => $total,
                'disetujui' => (int) ($perStatus['diterima'] ?? 0),
                'perbaikan' => (int) ($perStatus['direvisi'] ?? 0),
                'ditolak' => (int) ($perStatus['ditolak'] ?? 0),
                'diproses' => (int) ($perStatus['diproses'] ?? 0) + (int) ($perStatus['diajukan'] ?? 0),
                'draft' => (int) ($perStatus['draft'] ?? 0),
            ],
            'grafik_bulanan' => $grafik,
            'pengguna' => [
                'total' => User::count(),
                'inovator' => (int) ($pengguna['inovator'] ?? 0),
                'verifikator' => (int) ($pengguna['verifikator'] ?? 0),
                'admin' => (int) ($pengguna['admin'] ?? 0),
            ],
            'indikator' => [
                'total' => Indicator::count(),
                'dalam_scope' => Indicator::dalamScope()->count(),
                'wajib' => Indicator::where('wajib', true)->count(),
                'parameter_aktif' => IndicatorTier::where('tahun', now()->year)->count(),
            ],
        ]);
    }
}
