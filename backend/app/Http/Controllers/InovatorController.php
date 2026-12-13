<?php

namespace App\Http\Controllers;

use App\Exceptions\StatusTidakSesuai;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Requests\UpdateSubmissionRequest;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\Submission;
use App\Models\SubmissionParameter;
use App\Services\EvidenceStorage;
use App\Services\EvidenceUploadService;
use App\Services\PhysicalGateService;
use App\Services\SubmissionWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InovatorController extends Controller
{
    public function __construct(private SubmissionWorkflowService $workflow) {}

    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $counts = Submission::where('user_id', $userId)
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $ringkasan = [
            'draft' => (int) ($counts[Submission::STATUS_DRAFT] ?? 0),
            'proses' => (int) ($counts[Submission::STATUS_DIAJUKAN] ?? 0) + (int) ($counts[Submission::STATUS_DIPROSES] ?? 0),
            'revisi' => (int) ($counts[Submission::STATUS_DIREVISI] ?? 0),
            'selesai' => (int) ($counts[Submission::STATUS_DITERIMA] ?? 0),
            'ditolak' => (int) ($counts[Submission::STATUS_DITOLAK] ?? 0),
        ];

        $query = Submission::where('user_id', $userId)
            ->withCount(['parameters', 'evidences'])
            ->latest();

        if ($request->filled('status')) {
            $status = (string) $request->query('status');
            if ($status === 'proses') {
                $query->whereIn('status', [Submission::STATUS_DIAJUKAN, Submission::STATUS_DIPROSES]);
            } elseif (in_array($status, [
                Submission::STATUS_DRAFT,
                Submission::STATUS_DIAJUKAN,
                Submission::STATUS_DIPROSES,
                Submission::STATUS_DIREVISI,
                Submission::STATUS_DITERIMA,
                Submission::STATUS_DITOLAK,
            ], true)) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('q')) {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim((string) $request->query('q'))));
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->whereRaw('LOWER(judul) LIKE ?', [$like])
                ->orWhereRaw('LOWER(opd) LIKE ?', [$like]));
        }

        $submissions = $query->paginate(10)->withQueryString();
        $totalIndikator = Indicator::dalamScope()->count();
        $revisiPertama = Submission::where('user_id', $userId)
            ->where('status', Submission::STATUS_DIREVISI)
            ->latest('updated_at')
            ->first();

        return view('inovator.dashboard', compact('submissions', 'ringkasan', 'totalIndikator', 'revisiPertama'));
    }

    public function riwayat(Request $request): View
    {
        $submissions = Submission::where('user_id', $request->user()->id)
            ->with(['statusHistories.oleh'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $diminta = (int) $request->query('submission', 0);
        $selectedId = ($diminta > 0 && $submissions->getCollection()->contains('id', $diminta))
            ? $diminta
            : (int) ($submissions->first()?->id ?? 0);

        return view('inovator.riwayat', compact('submissions', 'selectedId'));
    }

    public function create(): View
    {
        return view('inovator.pengajuan-baru');
    }

    public function store(StoreSubmissionRequest $request): RedirectResponse
    {
        $submission = $this->workflow->buatDraft($request->user(), $request->validated());

        return redirect()
            ->route('inovator.show', $submission)
            ->with('success', 'Draft pengajuan dibuat. Lengkapi parameter indikator dan unggah berkas bukti.');
    }

    public function update(UpdateSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('update', $submission);

        $this->workflow->perbaruiInfoDasar($submission, $request->validated());

        return redirect()
            ->route('inovator.show', $submission)
            ->with('success', 'Informasi dasar pengajuan berhasil diperbarui.');
    }

    public function show(Request $request, Submission $submission): View
    {
        Gate::authorize('view', $submission);

        $indikators = Indicator::dalamScope()
            ->orderBy('urutan')
            ->orderBy('kode')
            ->with(['tiers' => fn ($q) => $q->where('tahun', $submission->tahun)->orderByDesc('bintang')])
            ->get();

        $dipilih = SubmissionParameter::where('submission_id', $submission->id)->get()->keyBy('indicator_id');
        $evidences = $submission->evidences()->orderBy('indicator_id')->get()->groupBy('indicator_id');
        $keputusan = $submission->decisions()->with('pemutus:id,name')->get()->keyBy('indicator_id');
        $kurangSubmit = $submission->bolehDiubah()
            ? $this->workflow->periksaKelengkapanSubmit($submission)
            : [];
        $jumlahKataRancangBangun = PhysicalGateService::hitungKata((string) $submission->deskripsi);

        return view('inovator.show', compact(
            'submission',
            'indikators',
            'dipilih',
            'evidences',
            'keputusan',
            'kurangSubmit',
            'jumlahKataRancangBangun',
        ));
    }

    public function simpanParameter(Request $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('update', $submission);

        $data = $request->validate([
            'indicator_id' => ['required', 'integer', 'exists:indicators,id'],
            'tier_id' => ['required', 'integer', 'exists:indicator_tiers,id'],
        ]);

        $indikator = Indicator::findOrFail($data['indicator_id']);

        try {
            $this->workflow->simpanParameter($submission, $indikator, (int) $data['tier_id']);
        } catch (ValidationException $e) {
            $pesan = collect($e->errors())->flatten()->first() ?? 'Parameter tidak valid.';

            return redirect()
                ->to(route('inovator.show', $submission).'#indikator-'.$indikator->kode)
                ->with('error', $pesan);
        }

        return redirect()
            ->to(route('inovator.show', $submission).'#indikator-'.$indikator->kode)
            ->with('success', "Parameter indikator #{$indikator->kode} tersimpan.");
    }

    public function hapusParameter(Request $request, Submission $submission, Indicator $indicator): RedirectResponse
    {
        Gate::authorize('update', $submission);

        try {
            $this->workflow->hapusParameter($submission, $indicator);
        } catch (ValidationException $e) {
            $pesan = collect($e->errors())->flatten()->first() ?? 'Indikator tidak dapat dibatalkan.';

            return redirect()
                ->to(route('inovator.show', $submission).'#indikator-'.$indicator->kode)
                ->with('error', $pesan);
        }

        return redirect()
            ->to(route('inovator.show', $submission).'#indikator-'.$indicator->kode)
            ->with('success', "Pilihan indikator opsional #{$indicator->kode} dibatalkan.");
    }

    public function uploadEvidence(Request $request, Submission $submission, EvidenceUploadService $uploader): RedirectResponse
    {
        Gate::authorize('update', $submission);

        $data = $request->validate([
            'indicator_id' => ['required', 'integer', 'exists:indicators,id'],
            'file' => ['required', 'file', 'max:20480'],
            'tahun_dokumen' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $indikator = Indicator::findOrFail($data['indicator_id']);

        $uploader->simpan(
            $submission,
            $indikator,
            $request->file('file'),
            isset($data['tahun_dokumen']) ? (int) $data['tahun_dokumen'] : null,
            wajibPilihTier: false,
        );

        return redirect()
            ->to(route('inovator.show', $submission).'#indikator-'.$indikator->kode)
            ->with('success', "Berkas bukti indikator #{$indikator->kode} berhasil diunggah.");
    }

    public function fileEvidence(Request $request, Evidence $evidence): StreamedResponse
    {
        Gate::authorize('view', $evidence->submission);
        abort_unless(EvidenceStorage::ada($evidence->path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        return EvidenceStorage::kirim($evidence->path, $evidence->nama_asli, $evidence->mime);
    }

    public function hapusEvidence(Request $request, Evidence $evidence): RedirectResponse
    {
        $submission = $evidence->submission;
        Gate::authorize('update', $submission);

        $kode = $evidence->indicator?->kode;
        $path = $evidence->path;
        $evidence->delete();
        EvidenceStorage::hapus($path);

        $tujuan = route('inovator.show', $submission).($kode ? '#indikator-'.$kode : '');

        return redirect()->to($tujuan)->with('success', 'Berkas bukti dihapus.');
    }

    public function submit(Request $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('view', $submission);

        $hasil = $this->workflow->ajukan($submission, $request->user());

        if ($hasil['sudah_terkirim']) {
            return redirect()->route('inovator.submit.sukses', $submission);
        }

        if (! $hasil['ok']) {
            $ringkas = collect($hasil['kurang'])->pluck('pesan')->take(4)->implode(' • ');

            return redirect()
                ->route('inovator.show', $submission)
                ->with('error', 'Pengajuan belum lengkap: '.$ringkas)
                ->with('submit_kurang', $hasil['kurang']);
        }

        return redirect()
            ->route('inovator.submit.sukses', $submission)
            ->with('success', "Pengajuan {$submission->kode} ({$submission->judul}) terkirim dan menunggu verifikasi.");
    }

    public function submitSukses(Request $request, Submission $submission): View|RedirectResponse
    {
        Gate::authorize('view', $submission);

        if ($submission->bolehDiubah()) {
            return redirect()->route('inovator.show', $submission);
        }

        return view('inovator.submit-sukses', compact('submission'));
    }

    public function destroy(Request $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('view', $submission);

        try {
            $this->workflow->hapusDraft($submission);
        } catch (StatusTidakSesuai $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('inovator.dashboard')->with('success', 'Draft pengajuan berhasil dihapus.');
    }
}
