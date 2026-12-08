<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tiers/thresholds ("parameter" in the UI) — one indicator_tiers row per year. */
class ParameterController extends Controller
{
    /**
     * GET /api/admin/indicators/{indicator}/parameters — role: admin. Query: ?tahun=
     */
    public function index(Request $request, Indicator $indicator): JsonResponse
    {
        $tahun = (int) $request->query('tahun', now()->year);

        return response()->json([
            'indicator' => ['kode' => $indicator->kode, 'nama' => $indicator->nama],
            'tahun' => $tahun,
            'data' => $indicator->tiers()
                ->where('tahun', $tahun)
                ->orderByDesc('bintang')
                ->get()
                ->map(fn ($t) => [
                    'id' => $t->id,
                    'bintang' => $t->bintang,
                    'label' => $t->label,
                    'deskripsi_bukti' => $t->deskripsi_bukti,
                    'konfigurasi' => $t->konfigurasi,
                ]),
        ]);
    }

    /**
     * POST /api/admin/indicators/{indicator}/parameters — role: admin
     */
    public function store(Request $request, Indicator $indicator): JsonResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bintang' => ['required', 'integer', 'min:1', 'max:3'],
            'label' => ['required', 'string', 'max:255'],
            'deskripsi_bukti' => ['nullable', 'string', 'max:2000'],
            'konfigurasi' => ['nullable', 'array'],
        ]);

        $kembar = IndicatorTier::where('indicator_id', $indicator->id)
            ->where('tahun', $data['tahun'])
            ->where('bintang', $data['bintang'])
            ->exists();

        abort_if($kembar, 422, "Tingkat bintang {$data['bintang']} untuk tahun {$data['tahun']} sudah ada.");

        $tier = IndicatorTier::create([...$data, 'indicator_id' => $indicator->id]);

        return response()->json(['id' => $tier->id], 201);
    }

    /**
     * PUT /api/admin/parameters/{tier} — role: admin
     */
    public function update(Request $request, IndicatorTier $tier): JsonResponse
    {
        $data = $request->validate([
            'label' => ['sometimes', 'string', 'max:255'],
            'deskripsi_bukti' => ['nullable', 'string', 'max:2000'],
            'konfigurasi' => ['nullable', 'array'],
        ]);

        $tier->update($data);

        return response()->json(['id' => $tier->id]);
    }

    /**
     * DELETE /api/admin/parameters/{tier} — role: admin
     */
    public function destroy(Request $request, IndicatorTier $tier): JsonResponse
    {
        $dipakai = $tier->submissionParams()->exists();

        abort_if($dipakai, 422, 'Tingkat ini sudah dipakai di pengajuan — tidak boleh dihapus.');

        $tier->delete();

        return response()->json(null, 204);
    }
}
