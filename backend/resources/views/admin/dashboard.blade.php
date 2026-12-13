@extends('layouts.app')

@section('title', 'Dashboard — Admin')

@php
    $badgeStyle = [
        'analisis-ai' => 'bg-sky-50 text-sky-700',
        'auth' => 'bg-slate-100 text-slate-700',
        'indikator' => 'bg-violet-50 text-violet-700',
        'pengguna' => 'bg-indigo-50 text-indigo-700',
        'pengajuan' => 'bg-rose-50 text-rose-700',
    ];

    $totalPengguna = (int) ($ringkasan_pengguna['total'] ?? 0);
    $jumlahInovator = (int) ($ringkasan_pengguna['breakdown'][0]['jumlah'] ?? 0);
    $inovatorPct = $totalPengguna > 0 ? round(($jumlahInovator / $totalPengguna) * 100, 1) : 0;

    $grafik = collect($grafik_bulanan);
    $maxGrafik = max(1, (int) $grafik->max('jumlah'));
@endphp

@section('content')
<div class="space-y-6 overflow-x-hidden">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3v-6h6v6h3a1 1 0 001-1V10"/>
        </svg>
        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="font-medium text-slate-700" aria-current="page">Dashboard</span>
    </nav>

    {{-- Heading --}}
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Ringkasan Sistem</h1>
        <p class="mt-1 text-sm text-slate-500">
            Kondisi pemrosesan dokumen inovasi dan konfigurasi SIGAP per {{ $tanggal_ringkasan }}.
        </p>
    </div>

    {{-- Row 1: Kartu Inovasi (2/3) + Pengguna & Indikator (1/3) --}}
    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Kartu Inovasi --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <div>
                    <p class="text-sm text-slate-500">Total Pengajuan Inovasi</p>
                    <p class="mt-2 text-4xl font-semibold text-slate-900">{{ $ringkasan_inovasi['total_diproses'] }}</p>
                    <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                        <span>{{ $ringkasan_inovasi['pertumbuhan'] }}</span>
                    </p>
                </div>
            </div>

            {{-- Breakdown chip responsive --}}
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="min-w-0 rounded-lg bg-slate-50 p-2.5">
                    <p class="truncate text-xs text-slate-500">Disetujui</p>
                    <p class="text-lg font-semibold text-emerald-600">{{ $ringkasan_inovasi['disetujui'] }}</p>
                </div>
                <div class="min-w-0 rounded-lg bg-slate-50 p-2.5">
                    <p class="truncate text-xs text-slate-500">Perbaikan</p>
                    <p class="text-lg font-semibold text-amber-600">{{ $ringkasan_inovasi['perbaikan'] }}</p>
                </div>
                <div class="min-w-0 rounded-lg bg-slate-50 p-2.5">
                    <p class="truncate text-xs text-slate-500">Ditolak</p>
                    <p class="text-lg font-semibold text-rose-600">{{ $ringkasan_inovasi['ditolak'] }}</p>
                </div>
                <div class="min-w-0 rounded-lg bg-slate-50 p-2.5">
                    <p class="truncate text-xs text-slate-500">Diproses</p>
                    <p class="text-lg font-semibold text-slate-700">{{ $ringkasan_inovasi['diproses'] }}</p>
                </div>
            </div>

            {{-- Chart 6 Bulan Terakhir (Zero-CDN SVG) --}}
            <div class="mt-6" aria-label="Grafik pengajuan inovasi 6 bulan terakhir">
                <div class="grid h-44 grid-cols-6 items-end gap-3 pt-6">
                    @foreach ($grafik as $idx => $item)
                        @php
                            $tinggi = $item->jumlah > 0 ? max(10, (int) round(($item->jumlah / $maxGrafik) * 100)) : 4;
                            $terbaru = $idx === $grafik->count() - 1;
                        @endphp
                        <div class="flex h-full flex-col items-center justify-end gap-1.5">
                            <span class="text-xs font-semibold text-slate-700">{{ $item->jumlah }}</span>
                            <div class="flex w-full max-w-14 flex-1 items-end">
                                <div
                                    class="w-full rounded-t-md transition-all {{ $terbaru ? 'bg-maroon' : 'bg-brand-200' }}"
                                    style="height: {{ $tinggi }}%"
                                    title="{{ $item->bulan }}: {{ $item->jumlah }} pengajuan"
                                ></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $item->bulan }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Kartu Pengguna + Indikator --}}
        <div class="space-y-6">

            {{-- Total Pengguna --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <p class="text-sm text-slate-500">Total Pengguna</p>
                <p class="mt-2 text-4xl font-semibold text-slate-900">{{ $totalPengguna }}</p>

                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ (int) round($inovatorPct) }}" aria-valuemin="0" aria-valuemax="100" aria-label="Proporsi inovator">
                    <div
                        class="h-full rounded-full bg-gradient-to-r from-maroon via-rose-400 to-rose-200"
                        style="width: {{ min(100, $inovatorPct) }}%"
                    ></div>
                </div>

                <ul class="mt-3 space-y-1 text-xs text-slate-600">
                    @foreach ($ringkasan_pengguna['breakdown'] as $item)
                        <li class="flex items-center justify-between gap-2">
                            <span class="flex min-w-0 items-center gap-2">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-maroon"></span>
                                <span class="truncate">{{ $item['peran'] }}</span>
                            </span>
                            <span class="shrink-0 font-medium text-slate-700">{{ $item['jumlah'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Indikator Aktif --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <p class="text-sm text-slate-500">Indikator Aktif</p>
                <p class="mt-2 text-4xl font-semibold text-slate-900">
                    {{ $ringkasan_indikator['aktif'] }}<span class="text-xl text-slate-400"> / {{ $ringkasan_indikator['total'] }}</span>
                </p>
                <p class="mt-2 text-xs font-medium text-emerald-700">
                    {{ $ringkasan_indikator['parameter_aktif'] }} parameter penilaian aktif
                </p>
            </div>

        </div>

    </div>

    {{-- Row 2: Shortcut (1/3) + Aktivitas (2/3) --}}
    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Shortcut --}}
        <div class="space-y-4">

            <a
                href="{{ route('admin.pengguna.index') }}"
                class="group flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50"
            >
                <div class="shrink-0 rounded-xl bg-slate-100 p-3 text-slate-600 group-hover:bg-white group-hover:text-maroon">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="9" cy="8" r="3.5" stroke-width="1.8"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 20c0-3.314 2.686-6 6-6s6 2.686 6 6"/>
                        <circle cx="17" cy="9" r="2.5" stroke-width="1.8"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 19c0-2.21-1.79-4-4-4"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-slate-800 group-hover:text-maroon">Kelola Akun Pengguna</p>
                    <p class="mt-1 break-words text-xs text-slate-500">Tambah pengguna, atur peran, dan status akun.</p>
                </div>
                <svg class="mt-2 h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a
                href="{{ route('admin.indikator.index') }}"
                class="group flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50"
            >
                <div class="shrink-0 rounded-xl bg-slate-100 p-3 text-slate-600 group-hover:bg-white group-hover:text-maroon">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5h18M6 12h12M10 19h4"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-slate-800 group-hover:text-maroon">Konfigurasi Indikator &amp; Parameter</p>
                    <p class="mt-1 break-words text-xs text-slate-500">Atur kriteria pemenuhan dan format bukti.</p>
                </div>
                <svg class="mt-2 h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

        </div>

        {{-- Aktivitas Terbaru --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Aktivitas Terbaru</h2>
                <a href="{{ route('verifikator.riwayat-audit') }}" class="text-xs font-medium text-maroon hover:underline">Lihat semua</a>
            </div>

            @if ($aktivitas_terbaru->isEmpty())
                <p class="mt-6 text-center text-sm text-slate-500">Belum ada aktivitas tercatat.</p>
            @else
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($aktivitas_terbaru as $item)
                        <li class="flex flex-wrap items-start gap-3 py-3 sm:flex-nowrap sm:gap-4">
                            <div class="w-20 shrink-0 text-xs text-slate-500">
                                <p class="font-medium text-slate-700">{{ $item->tanggal }}</p>
                                <p>{{ $item->waktu }}</p>
                            </div>
                            <x-avatar :name="$item->aktor" size="sm" tone="neutral" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-slate-800 [overflow-wrap:anywhere]">
                                    <span class="font-semibold">{{ $item->aktor }}</span>
                                    <span class="text-slate-500"> — {{ $item->keterangan }}</span>
                                </p>
                            </div>
                            <span class="w-full self-start rounded-full px-2.5 py-0.5 text-xs font-medium sm:ml-auto sm:w-auto sm:shrink-0 {{ $badgeStyle[$item->status] ?? 'bg-slate-100 text-slate-700' }}">
                                • {{ $item->label }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

    </div>

</div>
@endsection
