@extends('layouts.app')

@section('title', 'Riwayat Status Pengajuan — SIGAP Inovasi')

@php
    $badge_map = [
        \App\Models\Submission::STATUS_DRAFT => ['label' => 'Draft', 'class' => 'bg-status-draft text-status-draft-ink', 'tone' => 'draft'],
        \App\Models\Submission::STATUS_DIAJUKAN => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-status-proses text-status-proses-ink', 'tone' => 'proses'],
        \App\Models\Submission::STATUS_DIPROSES => ['label' => 'Sedang Diverifikasi', 'class' => 'bg-status-proses text-status-proses-ink', 'tone' => 'proses'],
        \App\Models\Submission::STATUS_DIREVISI => ['label' => 'Perlu Perbaikan', 'class' => 'bg-status-revisi text-status-revisi-ink', 'tone' => 'revisi'],
        \App\Models\Submission::STATUS_DITERIMA => ['label' => 'Disetujui', 'class' => 'bg-status-selesai text-status-selesai-ink', 'tone' => 'selesai'],
        \App\Models\Submission::STATUS_DITOLAK => ['label' => 'Ditolak', 'class' => 'bg-rose-100 text-rose-800', 'tone' => 'revisi'],
    ];

    $dot_map = [
        'netral' => 'bg-slate-300',
        'draft' => 'bg-status-draft-ink',
        'proses' => 'bg-status-proses-ink',
        'revisi' => 'bg-status-revisi-ink',
        'selesai' => 'bg-status-selesai-ink',
    ];

    $status_title_map = [
        \App\Models\Submission::STATUS_DRAFT => 'Draft dibuat',
        \App\Models\Submission::STATUS_DIAJUKAN => 'Pengajuan dikirim',
        \App\Models\Submission::STATUS_DIPROSES => 'Dalam proses verifikasi',
        \App\Models\Submission::STATUS_DIREVISI => 'Dikembalikan untuk perbaikan',
        \App\Models\Submission::STATUS_DITERIMA => 'Pengajuan disetujui',
        \App\Models\Submission::STATUS_DITOLAK => 'Pengajuan ditolak',
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div>
        <div class="flex items-center gap-1.5 text-xs text-ink">
            <a href="{{ route('inovator.dashboard') }}" class="text-muted hover:text-ink">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
            </a>
            <svg class="size-3.5 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7" />
            </svg>
            <span>Riwayat Status</span>
        </div>
        <h1 class="mt-2 text-2xl font-bold text-ink">Riwayat Status Pengajuan</h1>
        <p class="mt-1 text-sm text-muted">Jejak lengkap setiap perubahan status, dari draft hingga keputusan akhir.</p>
    </div>

    @if ($submissions->isEmpty())
        <div class="rounded-xl border border-dashed border-line bg-white p-10 text-center">
            <p class="text-sm font-medium text-ink">Belum ada pengajuan inovasi.</p>
            <p class="mt-1 text-xs text-muted">Buat draft pengajuan baru untuk mulai melacak riwayat verifikasi.</p>
            <a
                href="{{ route('inovator.pengajuan.baru') }}"
                class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-brand-600 px-4 text-sm font-medium text-white transition hover:bg-brand-700"
            >
                Buat Pengajuan Baru
            </a>
        </div>
    @else
        {{-- Pemilih pengajuan --}}
        <div class="flex flex-wrap gap-2">
            @foreach ($submissions as $index => $s)
                @php $isActive = $selectedId ? ($s->id === $selectedId) : ($index === 0); @endphp
                <button
                    type="button"
                    id="tab-btn-{{ $s->id }}"
                    data-select-riwayat="{{ $s->id }}"
                    class="riwayat-tab-btn cursor-pointer rounded-full border px-3 py-1.5 text-xs transition {{ $isActive ? 'border-brand-600 bg-brand-50 font-medium text-brand-600' : 'border-line bg-white text-muted hover:border-brand-200 hover:text-brand-600' }}"
                >
                    {{ $s->judul }}
                </button>
            @endforeach
        </div>

        {{-- Konten per pengajuan --}}
        @foreach ($submissions as $index => $s)
            @php
                $isActive = $selectedId ? ($s->id === $selectedId) : ($index === 0);
                $badge = $badge_map[$s->status] ?? ['label' => ucfirst($s->status), 'class' => 'bg-status-draft text-status-draft-ink', 'tone' => 'draft'];
                $histories = $s->statusHistories->sortBy('created_at')->values();

                $timeline = [];
                if ($histories->isEmpty()) {
                    $timeline[] = [
                        'title' => $status_title_map[$s->status] ?? ucfirst($s->status),
                        'actor' => auth()->user()->name ?? 'Inovator',
                        'time' => $s->created_at?->translatedFormat('d M Y, H:i') ?? '—',
                        'tone' => $badge['tone'],
                        'latest' => true,
                        'note' => $s->catatan_revisi,
                    ];
                } else {
                    foreach ($histories as $hIndex => $h) {
                        $hBadge = $badge_map[$h->status_baru] ?? ['tone' => 'netral'];
                        $timeline[] = [
                            'title' => $status_title_map[$h->status_baru] ?? ('Status: ' . ucfirst($h->status_baru)),
                            'actor' => $h->oleh?->name ?? 'Sistem',
                            'time' => $h->created_at?->translatedFormat('d M Y, H:i') ?? '—',
                            'tone' => $hBadge['tone'],
                            'status' => $h->status_baru,
                            'latest' => $hIndex === $histories->count() - 1,
                            'note' => $h->catatan,
                        ];
                    }
                }
            @endphp
            <div
                id="riwayat-panel-{{ $s->id }}"
                class="riwayat-panel grid gap-6 lg:grid-cols-3 {{ $isActive ? '' : 'hidden' }}"
            >
                {{-- Linimasa --}}
                <div class="lg:col-span-2">
                    <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                        <h2 class="text-base font-semibold text-ink">Linimasa {{ $s->judul }}</h2>

                        <ol class="mt-5">
                            @foreach ($timeline as $tIndex => $tl)
                                @php
                                    $dotClass = $dot_map[$tl['tone']] ?? $dot_map['netral'];
                                    $latestBadgeClass = match ($tl['tone']) {
                                        'proses' => 'bg-status-proses text-status-proses-ink',
                                        'revisi' => 'bg-status-revisi text-status-revisi-ink',
                                        'selesai' => 'bg-status-selesai text-status-selesai-ink',
                                        default => 'bg-status-draft text-status-draft-ink',
                                    };
                                @endphp
                                <li class="relative flex gap-4 pb-6 last:pb-0">
                                    @if ($tIndex < count($timeline) - 1)
                                        <span class="absolute left-[6px] top-6 h-full w-0.5 rounded-full bg-brand-200" aria-hidden="true"></span>
                                    @endif

                                    <span class="relative z-10 mt-1.5 size-3.5 shrink-0 rounded-full ring-4 ring-white {{ $dotClass }}"></span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink">{{ $tl['title'] }}</p>
                                            @if (!empty($tl['latest']))
                                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium {{ $latestBadgeClass }}">
                                                    Terbaru
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-xs text-muted">
                                            {{ $tl['actor'] }} · {{ $tl['time'] }}
                                        </p>
                                        @if (!empty($tl['note']))
                                            <p class="mt-3 rounded-lg border border-line bg-canvas px-3 py-2 text-xs leading-relaxed text-ink">
                                                <span class="font-medium">Catatan: </span>
                                                {{ $tl['note'] }}
                                            </p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>

                {{-- Ringkasan --}}
                <div class="space-y-4">
                    <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                        <h2 class="text-sm font-semibold text-ink">Status saat ini</h2>
                        <div class="mt-3">
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>

                        <p class="mt-4 text-sm font-medium text-ink">{{ $s->judul }}</p>
                        <p class="text-xs text-muted">{{ $s->kode }} · {{ $s->opd }}</p>

                        <dl class="mt-5 space-y-3 border-t border-line pt-4 text-xs">
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Jumlah perubahan</dt>
                                <dd class="font-medium text-ink">{{ count($timeline) }} tahap</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Dibuat</dt>
                                <dd class="font-medium text-ink">{{ $s->created_at?->translatedFormat('d M Y') ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Diperbarui</dt>
                                <dd class="font-medium text-ink">{{ $s->updated_at?->translatedFormat('d M Y') ?? '—' }}</dd>
                            </div>
                            @if ($s->total_skor !== null)
                                <div class="flex items-center justify-between">
                                    <dt class="text-muted">Total Skor</dt>
                                    <dd class="font-semibold text-ink">{{ number_format((float) $s->total_skor, 2) }}</dd>
                                </div>
                            @endif
                            @if ($s->predikat)
                                <div class="flex items-center justify-between">
                                    <dt class="text-muted">Predikat</dt>
                                    <dd class="font-semibold text-ink">{{ $s->predikat }}</dd>
                                </div>
                            @endif
                        </dl>

                        <a
                            href="{{ route('inovator.show', $s) }}"
                            class="mt-5 flex h-10 w-full items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-4 text-sm font-medium text-ink transition hover:bg-brand-50"
                        >
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            {{ $s->bolehDiubah() ? 'Lengkapi Pengajuan' : 'Lihat Detail Pengajuan' }}
                        </a>
                    </div>
                </div>
            </div>
        @endforeach

        @if (method_exists($submissions, 'hasPages') && $submissions->hasPages())
            <div class="pt-2">
                {{ $submissions->links() }}
            </div>
        @endif
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-select-riwayat]');
        if (!btn) return;
        const id = btn.getAttribute('data-select-riwayat');

        document.querySelectorAll('.riwayat-panel').forEach((panel) => panel.classList.add('hidden'));
        document.querySelectorAll('.riwayat-tab-btn').forEach((tab) => {
            tab.className = 'riwayat-tab-btn cursor-pointer rounded-full border px-3 py-1.5 text-xs transition border-line bg-white text-muted hover:border-brand-200 hover:text-brand-600';
        });

        document.getElementById('riwayat-panel-' + id)?.classList.remove('hidden');
        btn.className = 'riwayat-tab-btn cursor-pointer rounded-full border px-3 py-1.5 text-xs transition border-brand-600 bg-brand-50 font-medium text-brand-600';
    });
});
</script>
@endsection
