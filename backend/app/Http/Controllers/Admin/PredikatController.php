<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PredicateThreshold;
use App\Services\AdminManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Predicate thresholds per year (admin). Never hardcode predicate scores.
 */
class PredikatController extends Controller
{
    public function __construct(private AdminManagementService $adminService) {}

    /**
     * GET /api/admin/predikat — role: admin
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $query = PredicateThreshold::query()->orderBy('tahun')->orderBy('skor_min');

        if (! empty($validated['tahun'])) {
            $query->where('tahun', (int) $validated['tahun']);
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

        $existing = PredicateThreshold::where('tahun', $data['tahun'])
            ->where('nama_predikat', $data['nama_predikat'])
            ->first();

        $tumpangTindih = $this->adminService->predikatTumpangTindih(
            (int) $data['tahun'],
            (float) $data['skor_min'],
            (float) $data['skor_max'],
            $existing?->id,
        );

        abort_if($tumpangTindih, 422, 'Rentang skor tumpang tindih dengan ambang predikat lain di tahun yang sama.');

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
            'nama_predikat' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('predicate_thresholds', 'nama_predikat')
                    ->where('tahun', $predikat->tahun)
                    ->ignore($predikat->id),
            ],
            'skor_min' => ['sometimes', 'numeric', 'min:0', 'max:999'],
            'skor_max' => ['sometimes', 'numeric', 'min:0', 'max:999'],
        ]);

        $minBaru = (float) ($data['skor_min'] ?? $predikat->skor_min);
        $maxBaru = (float) ($data['skor_max'] ?? $predikat->skor_max);

        abort_if($maxBaru < $minBaru, 422, 'Skor maksimum harus lebih besar atau sama dengan skor minimum.');

        $tumpangTindih = $this->adminService->predikatTumpangTindih(
            (int) $predikat->tahun,
            $minBaru,
            $maxBaru,
            $predikat->id,
        );

        abort_if($tumpangTindih, 422, 'Rentang skor tumpang tindih dengan ambang predikat lain di tahun yang sama.');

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
