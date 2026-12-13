@extends('layouts.app')

@section('title', 'Dashboard Inovator — SIGAP Inovasi')

@php
    $nama_inovator = auth()->user()->name ?? 'Inovator';
    $first_name = explode(' ', trim($nama_inovator))[0] ?? 'Inovator';

    $status_badge = [
        \App\Models\Submission::STATUS_DRAFT => ['label' => 'Draft', 'class' => 'bg-status-draft text-status-draft-ink'],
        \App\Models\Submission::STATUS_DIAJUKAN => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-status-proses text-status-proses-ink'],
        \App\Models\Submission::STATUS_DIPROSES => ['label' => 'Dalam Proses Verifikasi', 'class' => 'bg-status-proses text-status-proses-ink'],
        \App\Models\Submission::STATUS_DIREVISI => ['label' => 'Perlu Perbaikan', 'class' => 'bg-status-revisi text-status-revisi-ink'],
        \App\Models\Submission::STATUS_DITERIMA => ['label' => 'Disetujui', 'class' => 'bg-status-selesai text-status-selesai-ink'],
        \App\Models\Submission::STATUS_DITOLAK => ['label' => 'Ditolak', 'class' => 'bg-rose-100 text-rose-800'],
    ];

    $counts = $ringkasan ?? ['draft' => 0, 'proses' => 0, 'revisi' => 0, 'selesai' => 0, 'ditolak' => 0];
    $totalIndikator = max(1, (int) ($totalIndikator ?? 1));
@endphp

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-xs text-ink" aria-label="Breadcrumb">
                <span class="text-muted">SIGAP Inovasi</span>
                <span class="text-muted">/</span>
                <span aria-current="page">Dashboard</span>
            </nav>
            <h1 class="mt-2 text-2xl font-bold text-ink">Selamat datang, {{ $first_name }}</h1>
            <p class="mt-1 text-sm text-muted">Pantau progres pengajuan inovasi Anda dan lengkapi dokumen yang diminta verifikator.</p>
        </div>

        <a
            href="{{ route('inovator.pengajuan.baru') }}"
            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-maroon px-4 text-sm font-medium text-white transition hover:bg-maroon-hover"
        >
            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Buat Pengajuan Inovasi Baru
        </a>
    </div>

    {{-- Pemberitahuan perbaikan dokumen --}}
    @if (($counts['revisi'] ?? 0) > 0 && isset($revisiPertama))
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-status-revisi-ink/15 bg-status-revisi/50 px-4 py-4">
            <div class="flex items-start gap-4">
                <svg class="mt-0.5 size-5 shrink-0 text-status-revisi-ink" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4m0 4h.01" />
                </svg>
                <div>
                    <p class="text-sm font-semibold text-status-revisi-ink">{{ $counts['revisi'] }} pengajuan perlu perbaikan</p>
                    <p class="mt-1 text-sm text-brand-900/70">
                        Verifikator meminta revisi dokumen pada “{{ $revisiPertama->judul }}”.
                    </p>
                </div>
            </div>

            <a
                href="{{ route('inovator.show', $revisiPertama) }}"
                class="inline-flex h-8 items-center justify-center gap-1.5 rounded-lg bg-maroon px-3 text-xs font-medium text-white transition hover:bg-maroon-hover"
            >
                Perbaiki sekarang →
            </a>
        </div>
    @endif

    {{-- Ringkasan status pengajuan --}}
    <div class="flex flex-col divide-y divide-line overflow-hidden rounded-xl border border-line bg-white shadow-sm md:flex-row md:divide-x md:divide-y-0">
        <a href="{{ route('inovator.dashboard', ['status' => 'draft']) }}" class="flex-1 px-5 py-5 transition hover:bg-canvas/40">
            <p class="text-xs font-medium text-muted">Draft</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-ink">{{ $counts['draft'] ?? 0 }}</p>
            <p class="mt-3 text-xs text-muted">Belum dikirim</p>
        </a>
        <a href="{{ route('inovator.dashboard', ['status' => 'proses']) }}" class="flex-1 px-5 py-5 transition hover:bg-canvas/40">
            <p class="text-xs font-medium text-muted">Dalam Proses Verifikasi</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-ink">{{ $counts['proses'] ?? 0 }}</p>
            <p class="mt-3 text-xs text-muted">Sedang ditinjau</p>
        </a>
        <a href="{{ route('inovator.dashboard', ['status' => 'direvisi']) }}" class="flex-1 px-5 py-5 transition hover:bg-canvas/40">
            <p class="text-xs font-medium text-muted">Perlu Perbaikan</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-status-revisi-ink">{{ $counts['revisi'] ?? 0 }}</p>
            <p class="mt-3 text-xs text-muted">Butuh tindakan Anda</p>
        </a>
        <a href="{{ route('inovator.dashboard', ['status' => 'diterima']) }}" class="flex-1 px-5 py-5 transition hover:bg-canvas/40">
            <p class="text-xs font-medium text-muted">Disetujui</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-ink">{{ $counts['selesai'] ?? 0 }}</p>
            <p class="mt-3 text-xs text-muted">Tahun {{ now()->year }}</p>
        </a>
    </div>

    {{-- Daftar pengajuan --}}
    <div class="overflow-hidden rounded-xl border border-line bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line px-5 py-4">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-semibold text-ink">Daftar Pengajuan</h2>
                @if (request()->filled('status') || request()->filled('q'))
                    <a href="{{ route('inovator.dashboard') }}" class="text-xs font-medium text-maroon hover:underline">Reset filter</a>
                @endif
            </div>
            <form method="GET" action="{{ route('inovator.dashboard') }}" class="relative flex w-full max-w-xs items-center gap-2">
                @if (request()->filled('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <label for="searchPengajuan" class="sr-only">Cari pengajuan</label>
                <input
                    id="searchPengajuan"
                    name="q"
                    type="search"
                    value="{{ request('q') }}"
                    placeholder="Cari judul atau OPD"
                    class="h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-slate-400 focus:border-maroon focus:outline-none"
                >
                <button type="submit" class="h-10 shrink-0 cursor-pointer rounded-lg border border-line px-3 text-xs font-semibold text-ink hover:bg-canvas">
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel daftar pengajuan inovasi">
            <table class="w-full min-w-[820px] text-left">
                <thead class="bg-canvas/60 text-xs font-semibold text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Judul Inovasi</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Kelengkapan Indikator</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($submissions as $s)
                        @php
                            $badge = $status_badge[$s->status] ?? ['label' => ucfirst($s->status), 'class' => 'bg-status-draft text-status-draft-ink'];
                            $done = (int) ($s->parameters_count ?? 0);
                            $percent = min(100, (int) round(($done / $totalIndikator) * 100));
                            $complete = $done >= $totalIndikator;
                            $progressColor = $complete ? 'bg-status-fill' : 'bg-maroon';
                            $tgl = ($s->submitted_at ?? $s->created_at)?->translatedFormat('d M Y') ?? '—';
                        @endphp
                        <tr class="hover:bg-brand-50/40">
                            <td class="px-4 py-4">
                                <a href="{{ route('inovator.show', $s) }}" class="text-sm font-medium text-ink hover:text-maroon hover:underline">
                                    {{ $s->judul }}
                                </a>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $s->kode }} · {{ $s->kategori ?: $s->opd }}
                                </p>
                            </td>
                            <td class="px-4 py-4 text-sm text-ink">{{ $tgl }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-status-track">
                                        <div class="h-1.5 rounded-full {{ $progressColor }}" style="width: {{ $percent }}%"></div>
                                    </div>
                                    <span class="text-xs text-muted">{{ $done }}/{{ $totalIndikator }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('inovator.show', $s) }}" title="{{ $s->bolehDiubah() ? 'Lengkapi pengajuan' : 'Lihat detail' }}" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink">
                                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    @if ($s->status === \App\Models\Submission::STATUS_DRAFT)
                                        <form method="POST" action="{{ route('inovator.destroy', $s) }}" onsubmit="return confirm('Hapus draft pengajuan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus draft" class="flex size-9 cursor-pointer items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-status-revisi-ink">
                                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('inovator.riwayat', ['submission' => $s->id]) }}" title="Lihat riwayat" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink">
                                            <svg viewBox="0 0 16 16" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2 8C2 11.3137 4.68629 14 8 14C11.3137 14 14 11.3137 14 8C14 4.68629 11.3137 2 8 2C6.32263 2.00631 4.71265 2.66082 3.50667 3.82667L2 5.33333" />
                                                <path d="M2 2V5.33H5.33" />
                                                <path d="M8 4.67V8.00571L10.67 9.34" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-muted">
                                Belum ada pengajuan. Mulai dengan menekan tombol <span class="font-medium text-ink">Buat Pengajuan Inovasi Baru</span>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($submissions, 'hasPages') && $submissions->hasPages())
            <div class="border-t border-line px-5 py-4">
                {{ $submissions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
