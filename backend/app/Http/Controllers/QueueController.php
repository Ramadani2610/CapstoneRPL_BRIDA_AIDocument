<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Services\AiRecommendationSummary;
use App\Services\QueueInspectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Verification queue (API). */
class QueueController extends Controller
{
    public function __construct(private QueueInspectionService $queueService) {}

    public function dashboard(): JsonResponse
    {
        return response()->json([
            'menunggu' => Submission::antrian()->count(),
            'diproses' => Submission::where('status', Submission::STATUS_DIPROSES)->count(),
            'selesai_hari_ini' => Submission::whereIn('status', [Submission::STATUS_DITERIMA, Submission::STATUS_DITOLAK])
                ->whereDate('decided_at', today())
                ->count(),
            'gagal' => $this->queueService->totalGagal(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Submission::query()->withCount('evidences');

        $tab = $request->query('tab', 'menunggu');
        if ($tab === 'selesai') {
            $query->whereIn('status', [Submission::STATUS_DITERIMA, Submission::STATUS_DITOLAK]);
        } else {
            $query->antrian();
        }

        if ($request->filled('q')) {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower((string) $request->query('q')));
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->whereRaw('LOWER(judul) LIKE ?', [$like])
                ->orWhereRaw('LOWER(opd) LIKE ?', [$like]));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $data = $query
            ->with([
                'user:id,name',
                'assessments' => fn ($a) => $a->select([
                    'id', 'submission_id', 'indicator_id', 'mesin', 'usulan_bintang', 'keyakinan', 'is_latest',
                ])->where('is_latest', true)->orderByDesc('id'),
            ])
            ->orderBy('submitted_at')
            ->paginate(10)
            ->through(function (Submission $s) {
                $ringkasanAi = AiRecommendationSummary::ringkas($s->assessments);

                return [
                    'id' => $s->id,
                    'kode' => $s->kode,
                    'judul' => $s->judul,
                    'opd' => $s->opd,
                    'diajukan_oleh' => $s->user?->name,
                    'tgl_diajukan' => $s->submitted_at?->toISOString(),
                    'jumlah_dokumen' => $s->evidences_count,
                    'status' => $s->status,
                    'saran_ai' => $ringkasanAi ? [
                        'type' => $ringkasanAi['type'],
                        'label' => $ringkasanAi['label'],
                        'score' => $ringkasanAi['score'],
                        'rata_bintang' => $ringkasanAi['rata_bintang'],
                    ] : null,
                ];
            });

        return response()->json($data);
    }

    public function show(Submission $submission): JsonResponse
    {
        Gate::authorize('review', $submission);

        $submission->load([
            'user:id,name',
            'parameters.indicator',
            'parameters.tier',
            'evidences.indicator',
            'decisions.indicator',
            'assessments' => fn ($a) => $a->where('is_latest', true)->orderByDesc('id'),
        ]);

        $assessments = $submission->assessments;
        $gateRow = $assessments->firstWhere('mesin', 'rules');
        $gateFindings = is_array($gateRow?->keluaran_mentah['temuan'] ?? null)
            ? $gateRow->keluaran_mentah['temuan']
            : [];
        $assessmentsNonGate = $assessments->where('mesin', '!=', 'rules');

        $perIndikator = [];

        foreach ($submission->parameters as $p) {
            $kode = $p->indicator?->kode;
            $evs = $submission->evidences->where('indicator_id', $p->indicator_id)->values();

            $perIndikator[] = [
                'indicator_kode' => $kode,
                'indicator_nama' => $p->indicator?->nama,
                'bobot' => $p->indicator?->bobot,
                'wajib' => (bool) $p->indicator?->wajib,
                'bintang_diklaim' => $p->bintang_diklaim,
                'tier_label' => $p->tier?->label,
                'evidences' => $evs->map(fn ($e) => [
                    'id' => $e->id,
                    'nama_asli' => $e->nama_asli,
                    'tipe_file' => $e->tipe_file,
                    'ukuran' => $e->ukuran,
                    'tahun_dokumen' => $e->tahun_dokumen,
                    'status_ocr' => $e->status_ocr,
                    'url' => '/api/evidences/'.$e->id.'/file',
                ]),
                'usulan_ai' => $assessmentsNonGate->where('indicator_id', $p->indicator_id)->map(fn ($a) => [
                    'mesin' => $a->mesin,
                    'versi_prompt' => $a->versi_prompt,
                    'usulan_bintang' => $a->usulan_bintang,
                    'keyakinan' => $a->keyakinan,
                    'ringkasan' => $a->ringkasan,
                    'fakta' => is_array($a->keluaran_mentah['fakta'] ?? null) ? $a->keluaran_mentah['fakta'] : [],
                    'catatan_kesenjangan' => is_array($a->keluaran_mentah['catatan_kesenjangan'] ?? null) ? $a->keluaran_mentah['catatan_kesenjangan'] : [],
                ])->values(),
                'keputusan' => $submission->decisions->firstWhere('indicator_id', $p->indicator_id)?->only([
                    'bintang_final', 'skor', 'catatan',
                ]),
            ];
        }

        return response()->json([
            'id' => $submission->id,
            'kode' => $submission->kode,
            'judul' => $submission->judul,
            'deskripsi' => $submission->deskripsi,
            'opd' => $submission->opd,
            'kategori' => $submission->kategori,
            'tahun' => $submission->tahun,
            'status' => $submission->status,
            'diajukan_oleh' => $submission->user?->name,
            'submitted_at' => $submission->submitted_at?->toISOString(),
            'gate_summary' => $gateRow?->ringkasan,
            'gate_findings' => $gateFindings,
            'per_indikator' => $perIndikator,
        ]);
    }

    public function failedJobs(): JsonResponse
    {
        $data = $this->queueService->daftarFailedJobs()->map(fn (array $j) => [
            'id' => $j['id'],
            'job' => $j['display_name'],
            'jenis_error' => $j['jenis_error'],
            'penjelasan' => $j['ringkasan_error'],
            'gagal_pada' => $j['failed_at']?->toISOString(),
            'bisa_retry' => true,
        ]);

        return response()->json(['data' => $data]);
    }

    public function retry(string $id): JsonResponse
    {
        $baris = $this->queueService->cariFailedJob($id);

        if (! $baris) {
            return response()->json([
                'message' => 'Job gagal tidak ditemukan.',
            ], 404);
        }

        $this->queueService->retryFailedJob($baris);

        return response()->json([
            'message' => 'Job dikirim ulang ke antrian.',
        ], 202);
    }
}
