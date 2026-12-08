<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PredicateThreshold;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Predicate thresholds per year (admin). Never hardcode predicate scores.
 */
class PredikatController extends Controller
{
    /**
     * GET /api/admin/predikat — role: admin
     */
    public function index(Request $request): JsonResponse
    {
        $query = PredicateThreshold::query()->orderBy('tahun')->orderBy('skor_min');

        if ($request->filled('tahun')) {
            $query->where('tahun', $request->query('tahun'));
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * POST /api/admin/predikat — role: admin
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'nama_predikat' => ['required', 'string', 'max:100'],
            'skor_min' => ['required', 'numeric', 'min:0', 'max:999'],
            'skor_max' => ['required', 'numeric', 'min:0', 'max:999', 'gte:skor_min'],
        ]);

        $baris = PredicateThreshold::updateOrCreate(
            ['tahun' => $data['tahun'], 'nama_predikat' => $data['nama_predikat']],
            $data,
        );

        return response()->json(['id' => $baris->id], 201);
    }

    /**
     * PUT /api/admin/predikat/{predikat} — role: admin
     */
    public function update(Request $request, PredicateThreshold $predikat): JsonResponse
    {
        $data = $request->validate([
            'nama_predikat' => ['sometimes', 'string', 'max:100'],
            'skor_min' => ['sometimes', 'numeric', 'min:0', 'max:999'],
            'skor_max' => ['sometimes', 'numeric', 'min:0', 'max:999'],
        ]);

        $predikat->update($data);

        return response()->json(['id' => $predikat->id]);
    }

    /**
     * DELETE /api/admin/predikat/{predikat} — role: admin
     */
    public function destroy(Request $request, PredicateThreshold $predikat): JsonResponse
    {
        $predikat->delete();

        return response()->json(null, 204);
    }
}
