<?php

namespace App\Http\Controllers;

use App\Exceptions\StatusTidakSesuai;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Requests\UpdateSubmissionRequest;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\Submission;
use App\Models\SubmissionParameter;
use App\Models\SubmissionStatusHistory;
use App\Services\SubmissionWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SubmissionController extends Controller
{
    public function __construct(private SubmissionWorkflowService $workflow) {}

    private function milikSendiri(Request $request, Submission $submission): void
    {
        Gate::authorize('view', $submission);
    }

    private function harusBisaDiubah(Submission $submission): void
    {
        abort_unless(
            $submission->bolehDiubah(),
            409,
            'Pengajuan berstatus "'.$submission->status.'" dan tidak dapat diubah lagi oleh inovator.'
        );
    }

    public function dashboard(Request $request): JsonResponse
    {
        $counts = Submission::where('user_id', $request->user()->id)
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return response()->json([
            'total' => (int) $counts->sum(),
            'draft' => (int) ($counts[Submission::STATUS_DRAFT] ?? 0),
            'proses' => (int) ($counts[Submission::STATUS_DIAJUKAN] ?? 0) + (int) ($counts[Submission::STATUS_DIPROSES] ?? 0),
            'revisi' => (int) ($counts[Submission::STATUS_DIREVISI] ?? 0),
            'selesai' => (int) ($counts[Submission::STATUS_DITERIMA] ?? 0),
            'ditolak' => (int) ($counts[Submission::STATUS_DITOLAK] ?? 0),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Submission::where('user_id', $request->user()->id)
            ->orderByDesc('updated_at');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $data = $query->paginate(10)->through(fn (Submission $s) => [
            'id' => $s->id,
            'kode' => $s->kode,
            'judul' => $s->judul,
            'kategori' => $s->kategori,
            'tahun' => $s->tahun,
            'status' => $s->status,
            'dibuat' => $s->created_at?->toISOString(),
            'diperbarui' => $s->updated_at?->toISOString(),
        ]);

        return response()->json($data);
    }

    public function store(StoreSubmissionRequest $request): JsonResponse
    {
        $submission = $this->workflow->buatDraft($request->user(), $request->validated());

        return response()->json([
            'id' => $submission->id,
            'kode' => $submission->kode,
            'judul' => $submission->judul,
            'status' => $submission->status,
        ], 201);
    }

    public function show(Request $request, Submission $submission): JsonResponse
    {
        $this->milikSendiri($request, $submission);

        $submission->load([
            'parameters.indicator',
            'parameters.tier',
            'parameters.evidences',
            'evidences.indicator',
            'decisions.indicator',
        ]);

        return response()->json([
            'id' => $submission->id,
            'kode' => $submission->kode,
            'judul' => $submission->judul,
            'deskripsi' => $submission->deskripsi,
            'opd' => $submission->opd,
            'kategori' => $submission->kategori,
            'tahun' => $submission->tahun,
            'status' => $submission->status,
            'catatan_revisi' => $submission->catatan_revisi,
            'total_skor' => $submission->total_skor,
            'predikat' => $submission->predikat,
            'submitted_at' => $submission->submitted_at?->toISOString(),
            'decided_at' => $submission->decided_at?->toISOString(),
            'parameters' => $submission->parameters->map(fn ($p) => [
                'indicator_kode' => $p->indicator?->kode,
                'indicator_nama' => $p->indicator?->nama,
                'bintang_diklaim' => $p->bintang_diklaim,
                'tier_label' => $p->tier?->label,
                'jumlah_berkas' => $p->evidences->count(),
            ]),
            'evidences' => $submission->evidences->map(fn ($e) => [
                'id' => $e->id,
                'indicator_kode' => $e->indicator?->kode,
                'nama_asli' => $e->nama_asli,
                'tipe_file' => $e->tipe_file,
                'ukuran' => $e->ukuran,
                'tahun_dokumen' => $e->tahun_dokumen,
                'status_ocr' => $e->status_ocr,
                'url' => '/api/evidences/'.$e->id.'/file',
            ]),
            'hasil' => $submission->decisions->map(fn ($d) => [
                'indicator_kode' => $d->indicator?->kode,
                'bintang_final' => $d->bintang_final,
                'skor' => $d->skor,
                'catatan' => $d->catatan,
            ]),
        ]);
    }

    public function update(UpdateSubmissionRequest $request, Submission $submission): JsonResponse
    {
        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        $submission = $this->workflow->perbaruiInfoDasar($submission, $request->validated());

        return response()->json(['id' => $submission->id, 'status' => $submission->status]);
    }

    public function destroy(Request $request, Submission $submission): JsonResponse
    {
        $this->milikSendiri($request, $submission);

        try {
            $this->workflow->hapusDraft($submission);
        } catch (StatusTidakSesuai $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(null, 204);
    }

    public function parameters(Request $request, Submission $submission): JsonResponse
    {
        $this->milikSendiri($request, $submission);

        $tahun = $submission->tahun;

        $indikators = Indicator::dalamScope()
            ->orderBy('kode')
            ->with(['tiers' => fn ($q) => $q->where('tahun', $tahun)->orderByDesc('bintang')])
            ->get();

        $dipilih = SubmissionParameter::where('submission_id', $submission->id)
            ->get()
            ->keyBy('indicator_id');

        $data = $indikators->map(function (Indicator $i) use ($dipilih) {
            $p = $dipilih->get($i->id);

            return [
                'indicator_kode' => $i->kode,
                'indicator_nama' => $i->nama,
                'bobot' => $i->bobot,
                'wajib' => $i->wajib,
                'tipe_bukti' => $i->tipe_bukti,
                'tiers' => $i->tiers->map(fn (IndicatorTier $t) => [
                    'id' => $t->id,
                    'bintang' => $t->bintang,
                    'label' => $t->label,
                    'deskripsi_bukti' => $t->deskripsi_bukti,
                ]),
                'dipilih' => $p ? [
                    'tier_id' => $p->tier_id,
                    'bintang_diklaim' => $p->bintang_diklaim,
                ] : null,
            ];
        });

        return response()->json(['tahun' => $tahun, 'data' => $data]);
    }

    public function simpanParameter(Request $request, Submission $submission, int $indicator): JsonResponse
    {
        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        $data = $request->validate([
            'tier_id' => ['required', 'integer', 'exists:indicator_tiers,id'],
        ]);

        $indikator = Indicator::where('kode', $indicator)->firstOrFail();
        $param = $this->workflow->simpanParameter($submission, $indikator, (int) $data['tier_id']);

        return response()->json([
            'indicator_kode' => $indikator->kode,
            'tier_id' => $param->tier_id,
            'bintang_diklaim' => $param->bintang_diklaim,
        ]);
    }

    public function hapusParameter(Request $request, Submission $submission, int $indicator): JsonResponse
    {
        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        $indikator = Indicator::where('kode', $indicator)->firstOrFail();
        $this->workflow->hapusParameter($submission, $indikator);

        return response()->json(null, 204);
    }

    public function submit(Request $request, Submission $submission): JsonResponse
    {
        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        $hasil = $this->workflow->ajukan($submission, $request->user());

        if (! $hasil['ok']) {
            if ($hasil['sudah_terkirim']) {
                return response()->json([
                    'message' => 'Pengajuan sudah dikirim sebelumnya.',
                ], 409);
            }

            return response()->json([
                'message' => 'Pengajuan belum lengkap.',
                'kurang' => $hasil['kurang'],
            ], 422);
        }

        return response()->json([
            'id' => $hasil['submission']->id,
            'status' => $hasil['submission']->status,
        ]);
    }

    public function riwayat(Request $request, Submission $submission): JsonResponse
    {
        $this->milikSendiri($request, $submission);

        $data = SubmissionStatusHistory::where('submission_id', $submission->id)
            ->with('oleh')
            ->orderBy('id')
            ->get()
            ->map(fn ($h) => [
                'status_lama' => $h->status_lama,
                'status_baru' => $h->status_baru,
                'catatan' => $h->catatan,
                'oleh' => $h->oleh?->name ?? 'Sistem',
                'waktu' => $h->created_at?->toISOString(),
            ]);

        return response()->json(['data' => $data]);
    }
}
