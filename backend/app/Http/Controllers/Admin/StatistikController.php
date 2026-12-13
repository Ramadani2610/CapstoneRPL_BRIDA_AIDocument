<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Aggregate counts for the admin dashboard. Read-only. */
class StatistikController extends Controller
{
    public function __construct(private AdminManagementService $adminService) {}

    /**
     * GET /api/admin/dashboard — role: admin
     */
    public function dashboard(Request $request): JsonResponse
    {
        $tahun = $this->adminService->tahunIndikatorAktif((int) $request->query('tahun', 0));
        $stat = $this->adminService->ringkasanStatistik($tahun);
        $perStatus = $stat['status_counts'];
        $pengguna = $stat['role_counts'];

        $grafik = $stat['grafik_bulanan']->map(fn (array $b) => [
            'bulan' => $b['kode_bulan'],
            'jumlah' => $b['jumlah'],
        ]);

        return response()->json([
            'inovasi' => [
                'total' => (int) $perStatus->sum(),
                'disetujui' => (int) ($perStatus['diterima'] ?? 0),
                'perbaikan' => (int) ($perStatus['direvisi'] ?? 0),
                'ditolak' => (int) ($perStatus['ditolak'] ?? 0),
                'diproses' => (int) ($perStatus['diproses'] ?? 0) + (int) ($perStatus['diajukan'] ?? 0),
                'draft' => (int) ($perStatus['draft'] ?? 0),
            ],
            'grafik_bulanan' => $grafik,
            'pengguna' => [
                'total' => (int) $pengguna->sum(),
                'inovator' => (int) ($pengguna['inovator'] ?? 0),
                'verifikator' => (int) ($pengguna['verifikator'] ?? 0),
                'admin' => (int) ($pengguna['admin'] ?? 0),
            ],
            'indikator' => $stat['indikator'],
        ]);
    }
}
