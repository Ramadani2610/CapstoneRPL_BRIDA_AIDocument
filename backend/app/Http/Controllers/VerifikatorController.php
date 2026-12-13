<?php

namespace App\Http\Controllers;

use App\Exceptions\IndikatorTidakTerdaftar;
use App\Exceptions\StatusTidakSesuai;
use App\Models\AiAssessment;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\Submission;
use App\Models\SubmissionParameter;
use App\Services\AiRecommendationSummary;
use App\Services\AuditFeedService;
use App\Services\DecisionService;
use App\Services\EvidenceStorage;
use App\Services\QueueInspectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerifikatorController extends Controller
{
    public function __construct(
        private DecisionService $decisionService,
        private QueueInspectionService $queueService,
        private AuditFeedService $auditFeed,
    ) {}

    /**
     * Dashboard verifikator — antrian pengajuan dengan filter & paginasi server-side.
     */
    public function dashboard(Request $request): View
    {
        $tab = (string) $request->query('tab', 'semua');
        $cari = trim((string) $request->query('q', ''));
        $indikatorKode = trim((string) $request->query('indikator', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Submission::query()
            ->with('user:id,name')
            ->withCount('evidences')
            ->with([
                'assessments' => fn ($a) => $a->select([
                    'id', 'submission_id', 'indicator_id', 'mesin', 'usulan_bintang', 'keyakinan', 'is_latest',
                ])->where('is_latest', true)->orderByDesc('id'),
                'parameters' => fn ($p) => $p->orderBy('id')->with('indicator:id,kode,nama'),
            ])
            ->whereIn('status', [
                Submission::STATUS_DIAJUKAN,
                Submission::STATUS_DIPROSES,
                Submission::STATUS_DIREVISI,
                Submission::STATUS_DITERIMA,
                Submission::STATUS_DITOLAK,
            ]);

        if ($tab === 'menunggu') {
            $query->whereIn('status', [Submission::STATUS_DIAJUKAN, Submission::STATUS_DIPROSES]);
        } elseif ($tab === 'selesai') {
            $query->whereIn('status', [Submission::STATUS_DITERIMA, Submission::STATUS_DITOLAK]);
        }

        if ($statusFilter !== '') {
            match ($statusFilter) {
                'Menunggu Review' => $query->where('status', Submission::STATUS_DIAJUKAN),
                'Sedang Direview' => $query->where('status', Submission::STATUS_DIPROSES),
                'Perlu Dokumen Tambahan' => $query->where('status', Submission::STATUS_DIREVISI),
                'Selesai' => $query->whereIn('status', [Submission::STATUS_DITERIMA, Submission::STATUS_DITOLAK]),
                default => null,
            };
        }

        if ($indikatorKode !== '' && ctype_digit($indikatorKode)) {
            $kodeInt = (int) $indikatorKode;
            $query->whereHas('parameters.indicator', fn ($q) => $q->where('kode', $kodeInt));
        }

        if ($cari !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($cari));
            $like = "%{$escaped}%";
            $query->where(function ($w) use ($like) {
                $w->whereRaw('LOWER(judul) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(opd) LIKE ?', [$like])
                    ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        $paginator = $query
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $items = $paginator->getCollection()
            ->map(function (Submission $s) {
                $indikatorKodes = $s->parameters
                    ->map(fn ($p) => $p->indicator?->kode)
                    ->filter()
                    ->map(fn ($kode) => (string) $kode)
                    ->unique()
                    ->values()
                    ->all();

                return [
                    'id' => $s->id,
                    'judul' => $s->judul,
                    'kodeInovasi' => $s->kode,
                    'opd' => $s->opd,
                    'inovator' => $s->user?->name ?? '—',
                    'tglDiajukan' => $s->submitted_at?->translatedFormat('d M Y') ?? '—',
                    'jumlahDokumen' => $s->evidences_count,
                    'aiRecommendation' => $this->saranAiDariAssessments($s->assessments),
                    'status' => $s->status,
                    'statusReview' => match ($s->status) {
                        Submission::STATUS_DIPROSES => 'Sedang Direview',
                        Submission::STATUS_DIREVISI => 'Perlu Dokumen Tambahan',
                        Submission::STATUS_DITERIMA => 'Selesai (Diterima)',
                        Submission::STATUS_DITOLAK => 'Selesai (Ditolak)',
                        default => 'Menunggu Review',
                    },
                    'indikator' => $indikatorKodes[0] ?? '—',
                    'indikatorKodes' => implode(',', $indikatorKodes),
                ];
            })
            ->all();

        return view('verifikator.dashboard', [
            'reviewItems' => $items,
            'submissionsPaginator' => $paginator,
            'ringkasan' => $this->ringkasan(),
            'daftarIndikator' => $this->daftarIndikator(),
            'filters' => [
                'tab' => $tab,
                'q' => $cari,
                'indikator' => $indikatorKode,
                'status' => $statusFilter,
            ],
        ]);
    }

    /**
     * Antrian Review — dokumen bermasalah (gagal OCR & failed_jobs) + progres AI berjalan.
     */
    public function antrianReview(): View
    {
        $items = [];

        $evidences = Evidence::with(['submission', 'indicator'])
            ->where('status_ocr', 'gagal')
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get();

        foreach ($evidences as $evidence) {
            $sub = $evidence->submission;
            $items[] = [
                'uid' => 'ocr:'.$evidence->id,
                'id' => $evidence->id,
                'jenis' => 'ocr',
                'fileName' => $evidence->nama_asli,
                'fileSize' => $this->labelUkuran((int) $evidence->ukuran),
                'submissionId' => $sub?->kode ?? '#'.$evidence->submission_id,
                'innovationName' => $sub?->judul ?? '—',
                'indicator' => 'Indikator '.(string) ($evidence->indicator?->kode ?? '—'),
                'icon' => 'text',
                'errorType' => 'Gagal OCR',
                'description' => $evidence->catatan ?: 'Teks dokumen tidak dapat dibaca.',
                'attempt' => 'Percobaan 1/3',
                'lastAttempt' => false,
                'failedAt' => $evidence->updated_at?->format('d M Y, H:i') ?? '—',
                'canRetry' => true,
                'retryLabel' => 'Proses Ulang',
                'reviewUrl' => $sub ? route('verifikator.review', ['submission' => $sub]) : null,
                'sortKey' => $evidence->updated_at?->timestamp ?? 0,
            ];
        }

        foreach ($this->queueService->daftarFailedJobs() as $job) {
            /** @var Submission|null $sub */
            $sub = $job['submission'];
            $attempts = (int) $job['attempts'];

            $items[] = [
                'uid' => 'job:'.$job['id'],
                'id' => $job['id'],
                'jenis' => 'job',
                'fileName' => 'Antrian Analisis AI',
                'fileSize' => $sub ? $sub->evidences_count.' berkas' : '—',
                'submissionId' => $sub?->kode ?? '#'.($job['submission_id'] ?: $job['id']),
                'innovationName' => $sub?->judul ?? 'Pengajuan (data antrian)',
                'indicator' => $sub
                    ? 'Indikator '.(string) ($sub->parameters->first()?->indicator?->kode ?? '—')
                    : 'Semua indikator',
                'icon' => $job['ikon'],
                'errorType' => $job['label'],
                'description' => $job['ringkasan_error'],
                'attempt' => 'Percobaan '.min($attempts, 3).'/3',
                'lastAttempt' => $attempts >= 3,
                'failedAt' => $job['failed_at']?->format('d M Y, H:i') ?? '—',
                'canRetry' => $attempts < 3,
                'retryLabel' => 'Coba Lagi',
                'reviewUrl' => $sub ? route('verifikator.review', ['submission' => $sub]) : null,
                'sortKey' => $job['failed_at']?->timestamp ?? 0,
            ];
        }

        usort($items, fn (array $a, array $b) => $b['sortKey'] <=> $a['sortKey']);
        $items = array_map(function (array $row): array {
            unset($row['sortKey']);

            return $row;
        }, array_slice($items, 0, 50));

        return view('verifikator.antrian-review', [
            'failedDocuments' => $items,
            'activeAiJobs' => $this->queueService->activeAiProgress(),
        ]);
    }

    public function antrianAiProgress(): JsonResponse
    {
        return response()->json([
            'jobs' => $this->queueService->activeAiProgress(),
        ]);
    }

    /**
     * Detail satu pengajuan untuk halaman Review interaktif (HITL).
     */
    public function review(Submission $submission): View
    {
        Gate::authorize('review', $submission);

        $submission->load([
            'user',
            'parameters.indicator',
            'parameters.tier',
            'evidences.indicator',
            'decisions.indicator',
        ]);

        $semuaUsulan = AiAssessment::where('submission_id', $submission->id)
            ->terbaru()
            ->orderBy('indicator_id')
            ->orderByDesc('id')
            ->get();

        // Pisahkan baris Gate Fisik (level pengajuan) agar tampil di banner khusus, bukan di kartu #21.
        $gateRow = $semuaUsulan->firstWhere('mesin', 'rules');
        $gateFindings = is_array($gateRow?->keluaran_mentah['temuan'] ?? null)
            ? $gateRow->keluaran_mentah['temuan']
            : [];

        $usulanPerIndikator = $semuaUsulan
            ->where('mesin', '!=', 'rules')
            ->groupBy('indicator_id');

        $indikatorAktif = Indicator::dalamScope()
            ->with(['tiers' => fn ($q) => $q->where('tahun', $submission->tahun)->orderByDesc('bintang')])
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();
        $paramByIndikator = $submission->parameters->keyBy('indicator_id');
        $keputusanByIndikator = $submission->decisions->keyBy('indicator_id');

        $perIndikator = $indikatorAktif->map(function (Indicator $ind) use ($submission, $usulanPerIndikator, $paramByIndikator, $keputusanByIndikator, $gateFindings) {
            $param = $paramByIndikator->get($ind->id);
            $keputusan = $keputusanByIndikator->get($ind->id);
            $temuanIndikator = array_values(array_filter(
                $gateFindings,
                fn (array $t): bool => isset($t['kode']) && (int) $t['kode'] === (int) $ind->kode
            ));

            return [
                'indicator_kode' => $ind->kode,
                'indicator_nama' => $ind->nama,
                'indicator_deskripsi' => $ind->deskripsi,
                'bobot' => $ind->bobot,
                'wajib' => (bool) $ind->wajib,
                'tiers' => $ind->tiers->map(fn ($t) => [
                    'bintang' => $t->bintang,
                    'label' => $t->label,
                    'deskripsi_bukti' => $t->deskripsi_bukti,
                ])->values()->all(),
                'sudah_diklaim' => $param !== null,
                'bintang_diklaim' => $param?->bintang_diklaim,
                'tier_label' => $param?->tier?->label,
                'gate_findings' => $temuanIndikator,
                'evidences' => $submission->evidences
                    ->where('indicator_id', $ind->id)
                    ->values()
                    ->map(fn (Evidence $e) => [
                        'id' => $e->id,
                        'nama_asli' => $e->nama_asli,
                        'tipe_file' => strtolower((string) $e->tipe_file),
                        'ukuran_label' => $this->labelUkuran((int) $e->ukuran),
                        'tahun_dokumen' => $e->tahun_dokumen,
                        'url' => route('verifikator.evidence.file', ['evidence' => $e->id]),
                    ])
                    ->all(),
                'usulan_ai' => ($usulanPerIndikator[$ind->id] ?? collect())->map(fn (AiAssessment $a) => [
                    'mesin' => $a->mesin,
                    'model' => $a->model,
                    'versi_prompt' => $a->versi_prompt,
                    'usulan_bintang' => $a->usulan_bintang,
                    'keyakinan' => $a->keyakinan,
                    'ringkasan' => $a->ringkasan,
                    'fakta' => is_array($a->keluaran_mentah['fakta'] ?? null) ? $a->keluaran_mentah['fakta'] : [],
                    'catatan_kesenjangan' => is_array($a->keluaran_mentah['catatan_kesenjangan'] ?? null) ? $a->keluaran_mentah['catatan_kesenjangan'] : [],
                ])->values()->all(),
                'keputusan' => $keputusan ? [
                    'bintang_final' => $keputusan->bintang_final,
                    'skor' => $keputusan->skor,
                    'catatan' => $keputusan->catatan,
                ] : null,
            ];
        })->values()->all();

        $bisaTindak = in_array($submission->status, DecisionService::statusBolehDiputuskan(), true);
        $bisaUbah = in_array($submission->status, DecisionService::statusBolehDiubah(), true);

        return view('verifikator.review', [
            'review' => [
                'id' => $submission->id,
                'kode' => $submission->kode,
                'judul' => $submission->judul,
                'deskripsi' => $submission->deskripsi,
                'opd' => $submission->opd,
                'kategori' => $submission->kategori,
                'tahun' => $submission->tahun,
                'status' => $submission->status,
                'catatan_revisi' => $submission->catatan_revisi,
                'diajukan_oleh' => $submission->user?->name ?? '—',
                'submitted_at' => $submission->submitted_at?->translatedFormat('d M Y, H:i') ?? '—',
                'total_skor' => $submission->total_skor,
                'predikat' => $submission->predikat,
                'gate_summary' => $gateRow?->ringkasan,
                'gate_findings' => $gateFindings,
                'per_indikator' => $perIndikator,
            ],
            'submission' => $submission,
            'bisaTindak' => $bisaTindak,
            'bisaUbah' => $bisaUbah,
            'expectedAssessments' => 1 + $submission->parameters->count(),
            'assessmentsAwal' => $semuaUsulan->count(),
            'aiJalan' => (bool) Cache::has(QueueInspectionService::CACHE_RUNNING_PREFIX.$submission->id),
        ]);
    }

    public function runAi(Submission $submission): RedirectResponse
    {
        if (! in_array($submission->status, DecisionService::statusBolehDiputuskan(), true)) {
            return redirect()
                ->route('verifikator.review', ['submission' => $submission])
                ->with('error', 'Analisis AI hanya untuk pengajuan yang sedang diproses.');
        }

        $dikirim = $this->queueService->dispatchAnalisisAi($submission->id);

        $pesan = $dikirim
            ? "Analisis AI untuk {$submission->kode} ({$submission->judul}) dimasukkan ke antrian. Progres ditampilkan di bawah."
            : "Analisis AI untuk {$submission->kode} sudah sedang berjalan di antrian.";

        return redirect()
            ->route('verifikator.antrian-review')
            ->with('success', $pesan);
    }

    public function aiStatus(Submission $submission): JsonResponse
    {
        $expected = 1 + $submission->parameters()->count();

        return response()->json([
            'status' => $submission->status,
            'assessments' => AiAssessment::where('submission_id', $submission->id)->terbaru()->count(),
            'expected' => $expected,
            'berjalan' => (bool) Cache::has(QueueInspectionService::CACHE_RUNNING_PREFIX.$submission->id),
        ]);
    }

    public function storeDecision(Request $request, Submission $submission): RedirectResponse
    {
        $keputusan = collect($request->input('keputusan', []))
            ->map(fn ($baris) => is_array($baris) ? $baris : [])
            ->filter(fn ($baris) => filled($baris['bintang_final'] ?? null))
            ->values();

        if ($keputusan->isEmpty()) {
            return back()->withInput()->with('error', 'Pilih nilai final untuk minimal satu indikator sebelum menyimpan.');
        }

        $validator = Validator::make(
            ['keputusan' => $keputusan->all()],
            [
                'keputusan' => ['required', 'array', 'min:1'],
                'keputusan.*.indicator_kode' => ['required', 'integer'],
                'keputusan.*.bintang_final' => ['required', 'integer', 'min:1', 'max:3'],
                'keputusan.*.catatan' => ['nullable', 'string', 'max:2000'],
            ],
        );

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        try {
            $hasil = $this->decisionService->simpanKeputusan(
                $submission,
                $keputusan->all(),
                $request->user()->id,
            );
        } catch (StatusTidakSesuai|IndikatorTidakTerdaftar $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $predikat = $hasil['predikat'] ?? 'belum ada ambang';

        $flash = $hasil['lengkap']
            ? 'Keputusan lengkap. Total skor '.number_format($hasil['total'], 2, ',', '.')." (predikat: {$predikat}). Pengajuan DITERIMA."
            : 'Keputusan sebagian disimpan. Pengajuan masih diproses — lengkapi penilaian indikator yang tersisa.';

        return redirect()
            ->route('verifikator.review', ['submission' => $submission])
            ->with('success', $flash);
    }

    public function requestRevisi(Request $request, Submission $submission): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        try {
            $this->decisionService->mintaRevisi($submission, $data['catatan'], $request->user()->id);
        } catch (StatusTidakSesuai $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('verifikator.dashboard')
            ->with('success', 'Revisi diminta. Inovator akan melihat catatan perbaikan di pengajuan '.Submission::formatKode($submission->id, $submission->tahun).'.');
    }

    public function reject(Request $request, Submission $submission): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        try {
            $this->decisionService->tolak($submission, $data['catatan'], $request->user()->id);
        } catch (StatusTidakSesuai $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('verifikator.dashboard')
            ->with('success', 'Pengajuan '.Submission::formatKode($submission->id, $submission->tahun).' telah ditolak dengan catatan resmi.');
    }

    public function retryJob(string $id): RedirectResponse
    {
        $baris = $this->queueService->cariFailedJob($id);

        if ($baris === null) {
            return back()->with('error', 'Job tidak ditemukan di antrian gagal.');
        }

        $this->queueService->retryFailedJob($baris);

        return back()->with('success', 'Job #'.$baris->id.' dikirim ulang ke antrian. Buka halaman ini lagi dalam beberapa saat untuk melihat hasilnya.');
    }

    public function retryAntrian(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
        ]);

        $gagal = [];
        $berhasil = 0;
        $submissionOcrDiantrikan = [];

        foreach ((array) $data['ids'] as $item) {
            $id = (string) ($item['id'] ?? '');
            $jenis = (string) ($item['jenis'] ?? '');

            if ($jenis === 'job') {
                $baris = $this->queueService->cariFailedJob($id);

                if ($baris === null) {
                    $gagal[] = 'Job antrian tidak ditemukan.';

                    continue;
                }

                $this->queueService->retryFailedJob($baris);
                $berhasil++;
            } elseif ($jenis === 'ocr') {
                if (! ctype_digit($id)) {
                    $gagal[] = 'ID berkas tidak valid.';

                    continue;
                }

                $evidence = Evidence::with('submission')->find((int) $id);

                if ($evidence === null || $evidence->status_ocr !== 'gagal') {
                    $gagal[] = 'Berkas tidak ditemukan atau sudah tidak gagal.';

                    continue;
                }

                if (! $evidence->submission || ! in_array($evidence->submission->status, DecisionService::statusBolehDiputuskan(), true)) {
                    $gagal[] = 'Pengajuan terkait tidak dalam status yang dapat diproses ulang.';

                    continue;
                }

                $evidence->update(['status_ocr' => 'belum', 'catatan' => null]);

                $subId = (int) $evidence->submission_id;
                if (! isset($submissionOcrDiantrikan[$subId])) {
                    $this->queueService->dispatchAnalisisAi($subId);
                    $submissionOcrDiantrikan[$subId] = true;
                }
                $berhasil++;
            } else {
                $gagal[] = 'Jenis dokumen tidak dikenal.';
            }
        }

        if ($berhasil === 0) {
            return response()->json([
                'ok' => false,
                'message' => implode(' ', $gagal),
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => $berhasil.' dokumen dikirim ulang ke antrian pemrosesan.',
        ]);
    }

    public function fileEvidence(Evidence $evidence): StreamedResponse
    {
        Gate::authorize('review', $evidence->submission);

        abort_unless(EvidenceStorage::ada($evidence->path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        return EvidenceStorage::kirim($evidence->path, $evidence->nama_asli, $evidence->mime);
    }

    public function gagalDiproses(): View
    {
        $berkasGagal = Evidence::query()
            ->with(['submission', 'indicator'])
            ->where('status_ocr', 'gagal')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Evidence $e) => [
                'jenis' => 'ocr',
                'id' => $e->id,
                'judul' => $e->submission?->judul,
                'kode' => $e->submission
                    ? Submission::formatKode($e->submission->id, $e->submission->tahun)
                    : '—',
                'berkas' => $e->nama_asli,
                'indikator' => $e->indicator?->nama,
                'error' => $e->catatan ?: 'OCR gagal membaca berkas',
                'waktu' => $e->updated_at?->translatedFormat('d M Y H:i') ?? '—',
                'url_review' => $e->submission_id
                    ? route('verifikator.review', ['submission' => $e->submission_id])
                    : null,
                'bisa_retry' => true,
            ]);

        $jobGagal = $this->queueService->daftarFailedJobs()->map(function (array $j) {
            /** @var Submission|null $sub */
            $sub = $j['submission'];

            return [
                'jenis' => 'job',
                'id' => $j['id'],
                'judul' => $sub?->judul ?? 'Job '.$j['display_name'],
                'kode' => $sub?->kode ?? '#'.$j['id'],
                'berkas' => 'Antrian pemrosesan AI',
                'indikator' => null,
                'error' => $j['ringkasan_error'],
                'waktu' => $j['failed_at']?->translatedFormat('d M Y H:i') ?? '—',
                'url_review' => $sub ? route('verifikator.review', ['submission' => $sub]) : null,
                'bisa_retry' => (int) ($j['attempts'] ?? 1) < 3,
                'percobaan' => 'Percobaan '.min((int) ($j['attempts'] ?? 1), 3).'/3',
            ];
        });

        return view('verifikator.gagal-diproses', [
            'items' => $berkasGagal->concat($jobGagal),
            'totalGagal' => $berkasGagal->count() + $jobGagal->count(),
        ]);
    }

    public function riwayatAudit(): View
    {
        $auditData = $this->auditFeed->terbaru(200, sertakanAuditLog: true)
            ->map(function (array $p) {
                $waktu = $p['waktu'];

                return [
                    'id' => $p['id'],
                    'date' => $waktu?->translatedFormat('d M Y') ?? '-',
                    'time' => $waktu?->format('H:i') ?? '-',
                    'actor' => $p['aktor'],
                    'actorType' => AuditFeedService::labelAktor($p['jenis_aktor']),
                    'action' => $p['aksi'],
                    'object' => $p['objek'],
                    'description' => $p['keterangan'] ?? '',
                ];
            })
            ->all();

        return view('verifikator.riwayat-audit', [
            'auditData' => $auditData,
        ]);
    }

    private function daftarIndikator(): array
    {
        return SubmissionParameter::query()
            ->join('indicators', 'indicators.id', '=', 'submission_parameters.indicator_id')
            ->distinct()
            ->orderBy('indicators.kode')
            ->pluck('indicators.nama', 'indicators.kode')
            ->map(fn ($nama) => (string) $nama)
            ->all();
    }

    /**
     * @param  Collection<int, AiAssessment>  $assessments
     * @return array{type: string, label: string, score: int, rata_bintang: float|null}|null
     */
    private function saranAiDariAssessments($assessments): ?array
    {
        return AiRecommendationSummary::ringkas($assessments);
    }

    private function ringkasan(): array
    {
        $counts = Submission::selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $diajukan = (int) ($counts[Submission::STATUS_DIAJUKAN] ?? 0);
        $diproses = (int) ($counts[Submission::STATUS_DIPROSES] ?? 0);

        return [
            'menunggu' => $diajukan + $diproses,
            'direvisi' => (int) ($counts[Submission::STATUS_DIREVISI] ?? 0),
            'diproses' => $diproses,
            'selesai' => (int) ($counts[Submission::STATUS_DITERIMA] ?? 0) + (int) ($counts[Submission::STATUS_DITOLAK] ?? 0),
            'gagal' => $this->queueService->totalGagal(),
        ];
    }

    private function labelUkuran(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024).' KB';
        }

        return round($bytes / (1024 * 1024), 1).' MB';
    }
}
