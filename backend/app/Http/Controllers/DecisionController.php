<?php

namespace App\Http\Controllers;

use App\Exceptions\IndikatorTidakTerdaftar;
use App\Exceptions\StatusTidakSesuai;
use App\Models\Submission;
use App\Models\VerificatorDecision;
use App\Services\DecisionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

class DecisionController extends Controller
{
    public function __construct(private DecisionService $service) {}

    public function store(Request $request, Submission $submission): JsonResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', 'array', 'min:1'],
            'keputusan.*.indicator_kode' => ['required', 'integer'],
            'keputusan.*.bintang_final' => ['required', 'integer', 'min:1', 'max:3'],
            'keputusan.*.catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $hasil = $this->service->simpanKeputusan($submission, $data['keputusan'], $request->user()->id);
        } catch (StatusTidakSesuai $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (IndikatorTidakTerdaftar $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $submission->refresh();

        return response()->json([
            'total_skor' => $hasil['total'],
            'predikat' => $hasil['predikat'],
            'status' => $hasil['status'],
            'lengkap' => $hasil['lengkap'],
            'rincian' => $submission->decisions()
                ->with('indicator')
                ->get()
                ->map(fn ($d) => [
                    'indicator_kode' => $d->indicator?->kode,
                    'bobot' => $d->bobot_saat_itu,
                    'bintang_final' => $d->bintang_final,
                    'skor' => $d->skor,
                ])
                ->values(),
        ], 201);
    }

    public function index(Request $request, Submission $submission): JsonResponse
    {
        Gate::authorize('review', $submission);
        $data = VerificatorDecision::where('submission_id', $submission->id)
            ->with(['indicator', 'pemutus'])
            ->get()
            ->map(fn ($d) => [
                'indicator_kode' => $d->indicator?->kode,
                'bobot_saat_itu' => $d->bobot_saat_itu,
                'bintang_final' => $d->bintang_final,
                'skor' => $d->skor,
                'sesuai_ai' => $d->sesuai_rekomendasi_ai,
                'catatan' => $d->catatan,
                'pemutus' => $d->pemutus?->name,
                'diputuskan_pada' => $d->diputuskan_pada?->toISOString(),
            ]);

        return response()->json(['data' => $data]);
    }

    public function mintaRevisi(Request $request, Submission $submission): JsonResponse
    {
        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        try {
            $this->service->mintaRevisi($submission, $data['catatan'], $request->user()->id);
        } catch (StatusTidakSesuai $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal memproses permintaan revisi.'], 500);
        }

        return response()->json(['id' => $submission->id, 'status' => Submission::STATUS_DIREVISI]);
    }

    public function tolak(Request $request, Submission $submission): JsonResponse
    {
        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        try {
            $this->service->tolak($submission, $data['catatan'], $request->user()->id);
        } catch (StatusTidakSesuai $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal memproses penolakan pengajuan.'], 500);
        }

        return response()->json(['id' => $submission->id, 'status' => Submission::STATUS_DITOLAK]);
    }
}
