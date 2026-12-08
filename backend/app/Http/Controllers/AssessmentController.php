<?php

namespace App\Http\Controllers;

use App\Jobs\JalankanAnalisisAi;
use App\Models\AiAssessment;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    public function run(Request $request, Submission $submission): JsonResponse
    {
        abort_unless(
            in_array($submission->status, [Submission::STATUS_DIAJUKAN, Submission::STATUS_DIPROSES], true),
            409,
            'Analisis hanya untuk pengajuan yang sedang diproses.'
        );

        JalankanAnalisisAi::dispatch($submission->id);

        return response()->json([
            'message' => 'Analisis dimasukkan ke antrian. Buka GET /api/submissions/{id}/assessments untuk hasilnya.',
            'submission_id' => $submission->id,
        ], 202);
    }

    public function index(Request $request, Submission $submission): JsonResponse
    {
        $data = AiAssessment::where('submission_id', $submission->id)
            ->with('indicator')
            ->orderBy('indicator_id')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($a) => [
                'indicator_kode' => $a->indicator?->kode,
                'indicator_nama' => $a->indicator?->nama,
                'mesin' => $a->mesin,
                'model' => $a->model,
                'usulan_bintang' => $a->usulan_bintang,
                'keyakinan' => $a->keyakinan,
                'ringkasan' => $a->ringkasan,
                'created_at' => $a->created_at?->toISOString(),
            ]);

        return response()->json(['data' => $data]);
    }
}
