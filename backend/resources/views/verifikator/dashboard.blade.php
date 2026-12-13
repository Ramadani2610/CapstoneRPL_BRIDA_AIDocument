@extends('layouts.app')

@section('title', 'Dashboard Verifikator - SIGAP Inovasi')

@section('content')
@php
    $jam = now()->hour;
    $sapaan = match (true) {
        $jam >= 4 && $jam < 11 => 'Selamat pagi',
        $jam >= 11 && $jam < 15 => 'Selamat siang',
        $jam >= 15 && $jam < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $filters = $filters ?? ['tab' => 'semua', 'q' => '', 'indikator' => '', 'status' => ''];
    $activeTab = $filters['tab'] ?: 'semua';
@endphp

<div class="space-y-6">

    {{-- Banner Header & Filter Form (Server-side) --}}
    <div class="rounded-2xl bg-brand-600 p-6 text-white shadow-sm md:p-8">
        <p class="mb-1 text-sm font-normal text-white/80">
            {{ $sapaan }}, {{ auth()->user()->name ?? 'Verifikator' }}
        </p>

        <h1 class="mb-2 text-2xl font-bold md:text-3xl">
            Antrian Review Dokumen
        </h1>

        <p class="mb-6 max-w-2xl text-sm font-light leading-relaxed text-white/90">
            {{ $ringkasan['menunggu'] }} pengajuan menunggu review Anda. Rekomendasi AI berbasis rubrik IID 2026 membantu, keputusan tetap di tangan Anda.
        </p>

        <form method="GET" action="{{ route('verifikator.dashboard') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            @if ($activeTab !== 'semua')
                <input type="hidden" name="tab" value="{{ $activeTab }}">
            @endif

            <div class="relative md:col-span-5">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35m1.35-5.4a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 0 1 13.5 0Z" />
                </svg>
                <label for="searchInput" class="sr-only">Cari pengajuan</label>
                <input
                    id="searchInput"
                    name="q"
                    type="search"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari judul, OPD, atau nama inovator"
                    class="w-full rounded-xl border-0 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 shadow-sm outline-none placeholder:text-slate-400 focus:ring-2 focus:ring-white/40"
                >
            </div>

            <div class="relative md:col-span-3">
                <label for="indikatorFilter" class="sr-only">Filter indikator</label>
                <select
                    id="indikatorFilter"
                    name="indikator"
                    onchange="this.form.submit()"
                    class="w-full cursor-pointer appearance-none rounded-xl border-0 bg-white px-4 py-2.5 pr-10 text-sm text-slate-700 shadow-sm outline-none focus:ring-2 focus:ring-white/40"
                >
                    <option value="">Semua indikator</option>
                    @foreach ($daftarIndikator as $kode => $nama)
                        <option value="{{ $kode }}" @selected((string) $filters['indikator'] === (string) $kode)>#{{ $kode }} · {{ $nama }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                </svg>
            </div>

            <div class="relative md:col-span-3">
                <label for="statusFilter" class="sr-only">Filter status</label>
                <select
                    id="statusFilter"
                    name="status"
                    onchange="this.form.submit()"
                    class="w-full cursor-pointer appearance-none rounded-xl border-0 bg-white px-4 py-2.5 pr-10 text-sm text-slate-700 shadow-sm outline-none focus:ring-2 focus:ring-white/40"
                >
                    <option value="">Semua status</option>
                    @foreach (['Menunggu Review', 'Sedang Direview', 'Perlu Dokumen Tambahan', 'Selesai'] as $st)
                        <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                </svg>
            </div>

            <div class="md:col-span-1">
                <button type="submit" class="w-full cursor-pointer rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/25 transition hover:bg-white/25">
                    Cari
                </button>
            </div>
        </form>
    </div>

    {{-- Tab Server-side & Peringatan Antrian Gagal --}}
    <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex w-full items-center gap-2 overflow-x-auto pb-1 sm:w-auto sm:pb-0" role="tablist" aria-label="Tab status pengajuan">
            @php
                $tabs = [
                    'semua' => ['label' => 'Semua', 'count' => $ringkasan['menunggu'] + $ringkasan['direvisi'] + $ringkasan['selesai']],
                    'menunggu' => ['label' => 'Menunggu Review', 'count' => $ringkasan['menunggu']],
                    'selesai' => ['label' => 'Selesai', 'count' => $ringkasan['selesai']],
                ];
            @endphp
            @foreach ($tabs as $key => $tabMeta)
                @php $isActive = $activeTab === $key; @endphp
                <a
                    href="{{ route('verifikator.dashboard', array_filter(['tab' => $key === 'semua' ? null : $key, 'q' => $filters['q'], 'indikator' => $filters['indikator']])) }}"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-xs font-medium transition {{ $isActive ? 'bg-maroon text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
                >
                    <span>{{ $tabMeta['label'] }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ $tabMeta['count'] }}
                    </span>
                </a>
            @endforeach

            <a
                href="{{ route('verifikator.dashboard', ['status' => 'Perlu Dokumen Tambahan']) }}"
                class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-xs font-medium transition {{ $filters['status'] === 'Perlu Dokumen Tambahan' ? 'bg-maroon text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
            >
                <span>Perlu Dokumen Tambahan</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $filters['status'] === 'Perlu Dokumen Tambahan' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $ringkasan['direvisi'] }}
                </span>
            </a>

            @if ($filters['q'] !== '' || $filters['indikator'] !== '' || $filters['status'] !== '' || $activeTab !== 'semua')
                <a href="{{ route('verifikator.dashboard') }}" class="shrink-0 text-xs font-semibold text-maroon hover:underline">
                    Reset
                </a>
            @endif
        </div>

        @if ($ringkasan['gagal'] > 0)
            <a href="{{ route('verifikator.antrian-review') }}" class="flex shrink-0 items-center gap-1.5 text-xs font-semibold text-maroon hover:underline">
                <svg class="h-4 w-4 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                </svg>
                <span>{{ $ringkasan['gagal'] }} dokumen gagal diproses AI →</span>
            </a>
        @else
            <span class="flex shrink-0 items-center gap-1.5 text-xs text-slate-400">
                <svg class="h-4 w-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 6 9 17l-5-5" />
                </svg>
                <span>Tidak ada pemrosesan AI yang gagal</span>
            </span>
        @endif
    </div>

    {{-- Tabel Data Pengajuan --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel antrian review pengajuan">
            <table class="w-full min-w-[900px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold text-slate-500">
                        <th scope="col" class="px-6 py-4">Pengajuan</th>
                        <th scope="col" class="px-4 py-4">Diajukan</th>
                        <th scope="col" class="px-4 py-4 text-center">Dokumen</th>
                        <th scope="col" class="px-4 py-4">Rekomendasi AI</th>
                        <th scope="col" class="px-4 py-4">Status Review</th>
                        <th scope="col" class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="reviewTableBody" class="divide-y divide-slate-100 text-sm text-slate-700">
                    @forelse ($reviewItems as $item)
                        @php
                            $ai = $item['aiRecommendation'];
                            $aiClass = match ($ai['type'] ?? null) {
                                'lolos' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                'bukti_lemah' => 'bg-amber-50 text-amber-800 ring-amber-200',
                                'keyakinan_rendah' => 'bg-rose-50 text-rose-700 ring-rose-200',
                                default => 'bg-slate-100 text-slate-500 ring-slate-200',
                            };
                            $statusBadgeClass = match ($item['status']) {
                                \App\Models\Submission::STATUS_DITERIMA => 'bg-emerald-50 text-emerald-700',
                                \App\Models\Submission::STATUS_DITOLAK => 'bg-rose-50 text-rose-700',
                                \App\Models\Submission::STATUS_DIREVISI => 'bg-amber-50 text-amber-800',
                                \App\Models\Submission::STATUS_DIPROSES => 'bg-blue-50 text-blue-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr
                            class="transition hover:bg-brand-50/40"
                            data-inovator="{{ strtolower($item['inovator']) }}"
                            data-indikators="{{ $item['indikatorKodes'] }}"
                        >
                            <td class="px-6 py-4">
                                <a href="{{ route('verifikator.review', ['submission' => $item['id']]) }}" class="font-semibold text-slate-900 hover:text-maroon hover:underline">
                                    {{ $item['judul'] }}
                                </a>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    <span class="font-mono">{{ $item['kodeInovasi'] }}</span> · {{ $item['opd'] }} · {{ $item['inovator'] }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">
                                {{ $item['tglDiajukan'] }}
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $item['jumlahDokumen'] }} berkas
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                @if ($ai)
                                    <div class="inline-flex flex-wrap items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $aiClass }}">
                                        <span>{{ $ai['label'] }}</span>
                                        <span class="font-semibold">{{ $ai['score'] }}%</span>
                                        @if (($ai['rata_bintang'] ?? null) !== null)
                                            <span class="opacity-80">· ★{{ $ai['rata_bintang'] }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Belum dianalisis</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $statusBadgeClass }}">
                                    {{ $item['statusReview'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <a
                                    href="{{ route('verifikator.review', ['submission' => $item['id']]) }}"
                                    class="inline-flex items-center justify-center rounded-lg bg-maroon px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-maroon-hover"
                                >
                                    {{ in_array($item['status'], [\App\Models\Submission::STATUS_DITERIMA, \App\Models\Submission::STATUS_DITOLAK], true) ? 'Lihat Detail' : 'Review' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                Tidak ada pengajuan yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($submissionsPaginator->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">
                {{ $submissionsPaginator->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
