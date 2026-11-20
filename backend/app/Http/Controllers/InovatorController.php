<?php

namespace App\Http\Controllers;

use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\Submission;
use App\Models\SubmissionParameter;
use App\Services\EvidenceStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InovatorController extends Controller
{
    public function index(Request $request): View
    {
        $submissions = Submission::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        $ringkasan = [
            'draft' => $submissions->where('status', Submission::STATUS_DRAFT)->count(),
            'proses' => $submissions->whereIn('status', [Submission::STATUS_DIAJUKAN, Submission::STATUS_DIPROSES])->count(),
            'revisi' => $submissions->where('status', Submission::STATUS_DIREVISI)->count(),
            'selesai' => $submissions->where('status', Submission::STATUS_DITERIMA)->count(),
        ];

        return view('inovator.index', compact('submissions', 'ringkasan'));
    }

    public function create(): View
    {
        return view('inovator.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'min:3', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'opd' => ['required', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $submission = Submission::create([
            ...$data,
            'user_id' => $request->user()->id,
            'tahun' => $data['tahun'] ?? now()->year,
            'status' => Submission::STATUS_DRAFT,
        ]);

        return redirect()
            ->route('inovator.show', $submission)
            ->with('success', 'Draft pengajuan dibuat. Lengkapi parameter indikator dan bukti.');
    }

    public function show(Request $request, Submission $submission): View
    {
        $this->milikSendiri($request, $submission);

        $indikators = Indicator::dalamScope()
            ->orderBy('kode')
            ->with(['tiers' => fn ($q) => $q->where('tahun', $submission->tahun)->orderByDesc('bintang')])
            ->get();

        $dipilih = SubmissionParameter::where('submission_id', $submission->id)->get()->keyBy('indicator_id');

        $evidences = $submission->evidences()->orderBy('indicator_id')->get()->groupBy('indicator_id');

        return view('inovator.show', compact('submission', 'indikators', 'dipilih', 'evidences'));
    }

    public function simpanParameter(Request $request, Submission $submission): RedirectResponse
    {
        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        $data = $request->validate([
            'indicator_id' => ['required', 'integer', 'exists:indicators,id'],
            'tier_id' => ['required', 'integer', 'exists:indicator_tiers,id'],
        ]);

        $tier = IndicatorTier::where('id', $data['tier_id'])
            ->where('indicator_id', $data['indicator_id'])
            ->where('tahun', $submission->tahun)
            ->first();

        if ($tier === null) {
            return back()->with('error', 'Tingkat yang dipilih tidak sesuai indikator atau tahun pengajuan.');
        }

        SubmissionParameter::updateOrCreate(
            ['submission_id' => $submission->id, 'indicator_id' => $data['indicator_id']],
            ['tier_id' => $tier->id, 'bintang_diklaim' => $tier->bintang],
        );

        return back()->with('success', 'Parameter indikator tersimpan.');
    }

    public function uploadEvidence(Request $request, Submission $submission): RedirectResponse
    {
        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        $data = $request->validate([
            'indicator_id' => ['required', 'integer', 'exists:indicators,id'],
            'file' => ['required', 'file', 'max:20480'],
            'tahun_dokumen' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $file = $data['file'];

        $path = EvidenceStorage::simpan($file, $submission->id);

        $submission->evidences()->create([
            'indicator_id' => $data['indicator_id'],
            'nama_asli' => $file->getClientOriginalName(),
            'path' => $path,
            'tipe_file' => strtolower($file->getClientOriginalExtension()),
            'mime' => $file->getClientMimeType(),
            'ukuran' => $file->getSize(),
            'tahun_dokumen' => $data['tahun_dokumen'] ?? null,
            'status_ocr' => 'belum',
            'uploaded_at' => now(),
        ]);

        return back()->with('success', 'Berkas bukti diunggah.');
    }

    public function hapusEvidence(Request $request, Evidence $evidence): RedirectResponse
    {
        $submission = $evidence->submission;

        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        EvidenceStorage::hapus($evidence->path);
        $evidence->delete();

        return back()->with('success', 'Berkas bukti dihapus.');
    }

    public function submit(Request $request, Submission $submission): RedirectResponse
    {
        $this->milikSendiri($request, $submission);
        $this->harusBisaDiubah($submission);

        if ($submission->parameters()->count() === 0) {
            return back()->with('error', 'Pilih minimal satu parameter indikator sebelum mengirim.');
        }

        DB::transaction(function () use ($submission, $request) {
            $lama = $submission->status;

            $submission->update([
                'status' => Submission::STATUS_DIAJUKAN,
                'submitted_at' => now(),
            ]);

            $submission->statusHistories()->create([
                'status_lama' => $lama,
                'status_baru' => Submission::STATUS_DIAJUKAN,
                'oleh_user_id' => $request->user()->id,
                'catatan' => 'Pengajuan dikirim',
            ]);
        });

        return redirect()->route('inovator.index')->with('success', 'Pengajuan terkirim dan menunggu verifikasi.');
    }

    private function milikSendiri(Request $request, Submission $submission): void
    {
        abort_unless($submission->user_id === $request->user()->id, 404);
    }

    private function harusBisaDiubah(Submission $submission): void
    {
        abort_unless($submission->bolehDiubah(), 403, 'Pengajuan sudah dikirim dan tidak dapat diubah.');
    }
}
