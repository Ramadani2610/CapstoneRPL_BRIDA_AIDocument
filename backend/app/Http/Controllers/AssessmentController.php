<?php

namespace App\Http\Controllers;

use App\Models\AiAssessment;
use App\Models\Submission;
use App\Services\DecisionService;
use App\Services\QueueInspectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssessmentController extends Controller
{
    public function __construct(private QueueInspectionService $queueService) {}

    public function run(Request $request, Submission $submission): JsonResponse
    {
        abort_unless(
            in_array($submission->status, DecisionService::statusBolehDiputuskan(), true),
            409,
            'Analisis hanya untuk pengajuan yang sedang diproses.'
        );

        $dikirim = $this->queueService->dispatchAnalisisAi($submission->id);

        return response()->json([
            'message' => $dikirim
                ? 'Analisis dimasukkan ke antrian. Buka GET /api/submissions/{id}/assessments untuk hasilnya.'
                : 'Analisis untuk pengajuan ini sudah sedang berjalan di antrian.',
            'submission_id' => $submission->id,
        ], 202);
    }

    public function index(Request $request, Submission $submission): JsonResponse
    {
        Gate::authorize('review', $submission);
        $data = AiAssessment::where('submission_id', $submission->id)
            ->terbaru()
            ->with('indicator')
            ->orderBy('indicator_id')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($a) => [
                'indicator_kode' => $a->indicator?->kode,
                'indicator_nama' => $a->indicator?->nama,
                'mesin' => $a->mesin,
                'model' => $a->model,
                'versi_prompt' => $a->versi_prompt,
                'usulan_bintang' => $a->usulan_bintang,
                'keyakinan' => $a->keyakinan,
                'ringkasan' => $a->ringkasan,
                'fakta' => is_array($a->keluaran_mentah['fakta'] ?? null) ? $a->keluaran_mentah['fakta'] : [],
                'catatan_kesenjangan' => is_array($a->keluaran_mentah['catatan_kesenjangan'] ?? null) ? $a->keluaran_mentah['catatan_kesenjangan'] : [],
                'created_at' => $a->created_at?->toISOString(),
            ]);

        return response()->json(['data' => $data]);
    }
}
