<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Indicator;
use App\Services\AdminManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Indicator master data (admin). No create/delete: weights come from the seeder. */
class IndicatorController extends Controller
{
    public function __construct(private AdminManagementService $adminService) {}

    /**
     * GET /api/admin/indicators — role: admin
     */
    public function index(Request $request): JsonResponse
    {
        $tahun = (int) $request->query('tahun', now()->year);

        $data = Indicator::orderBy('kode')
            ->withCount(['tiers as jumlah_tier' => fn ($q) => $q->where('tahun', $tahun)])
            ->get()
            ->map(fn (Indicator $i) => [
                'id' => $i->id,
                'kode' => $i->kode,
                'nama' => $i->nama,
                'deskripsi' => $i->deskripsi,
                'bobot' => $i->bobot,
                'wajib' => $i->wajib,
                'tipe_bukti' => $i->tipe_bukti,
                'rentang_tahun' => $i->rentang_tahun,
                'dalam_scope' => $i->dalam_scope,
                'jumlah_tier' => $i->jumlah_tier,
            ]);

        return response()->json(['tahun' => $tahun, 'data' => $data]);
    }

    /**
     * GET /api/admin/indicators/{indicator} — role: admin
     */
    public function show(Request $request, Indicator $indicator): JsonResponse
    {
        return response()->json([
            'kode' => $indicator->kode,
            'nama' => $indicator->nama,
            'deskripsi' => $indicator->deskripsi,
            'bobot' => $indicator->bobot,
            'wajib' => $indicator->wajib,
            'tipe_bukti' => $indicator->tipe_bukti,
            'dalam_scope' => $indicator->dalam_scope,
            'tiers' => $indicator->tiers()->orderBy('tahun')->orderByDesc('bintang')->get()->map(fn ($t) => [
                'id' => $t->id,
                'tahun' => $t->tahun,
                'bintang' => $t->bintang,
                'label' => $t->label,
                'deskripsi_bukti' => $t->deskripsi_bukti,
                'konfigurasi' => $t->konfigurasi,
            ]),
        ]);
    }

    /**
     * PUT /api/admin/indicators/{indicator} — role: admin.
     * Selaras dengan aturan update indikator Admin Web agar tidak terjadi split-brain.
     */
    public function update(Request $request, Indicator $indicator): JsonResponse
    {
        $data = $request->validate(AdminManagementService::aturanUpdateIndikator(parsial: true));
        $this->adminService->perbaruiIndikator($indicator, $data);

        return response()->json(['kode' => $indicator->kode]);
    }
}
