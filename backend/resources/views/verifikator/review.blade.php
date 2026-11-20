@extends('layouts.app')

@section('title', 'Review ' . $kode . ' - SIGAP Inovasi')

@section('content')

<div class="space-y-6">

    {{-- =========================================================
         1. BREADCRUMB + HEADER PENGJUAN
    ========================================================== --}}
    <div>
        <a
            href="{{ route('verifikator.antrian-review') }}"
            class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-[#7A1C1C] transition-colors mb-3"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke Antrian Review
        </a>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-gray-900 leading-snug">{{ $submission->judul }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    <span class="font-semibold text-gray-700">{{ $kode }}</span>
                    <span class="mx-1.5 text-gray-300">·</span>
                    {{ $submission->opd }}
                    <span class="mx-1.5 text-gray-300">·</span>
                    diajukan {{ $submission->submitted_at?->translatedFormat('d M Y') ?? '—' }}
                    oleh {{ $submission->user?->name ?? '—' }}
                </p>
            </div>

            <span class="shrink-0 inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold
                {{ $submission->status === 'diajukan' ? 'bg-amber-100 text-amber-800' : '' }}
                {{ $submission->status === 'diproses' ? 'bg-blue-100 text-blue-800' : '' }}
                {{ $submission->status === 'direvisi' ? 'bg-orange-100 text-orange-800' : '' }}
                {{ in_array($submission->status, ['diterima', 'ditolak'], true) ? 'bg-emerald-100 text-emerald-800' : '' }}">
                {{ $labelStatus[$submission->status] ?? $submission->status }}
            </span>
        </div>
    </div>

    {{-- =========================================================
         2. DESKRIPSI + RINGKASAN SKOR
    ========================================================== --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

        <div class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-gray-900 mb-2">Deskripsi Inovasi</h2>
            <p class="text-sm leading-relaxed text-gray-600 whitespace-pre-line">{{ $submission->deskripsi }}</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 space-y-3">
            <h2 class="text-sm font-semibold text-gray-900">Ringkasan Skor</h2>

            <div class="flex items-baseline justify-between">
                <span class="text-xs text-gray-500">Diklaim inovator</span>
                <span class="text-lg font-bold text-gray-900">{{ $totalSkor }}<span class="text-xs font-normal text-gray-400">/99</span></span>
            </div>

            <div class="flex items-baseline justify-between">
                <span class="text-xs text-gray-500">Keputusan verifikator</span>
                <span class="text-lg font-bold text-[#7A1C1C]">{{ $totalKeputusan }}<span class="text-xs font-normal text-gray-400">/99</span></span>
            </div>

            <div class="flex items-baseline justify-between border-t border-gray-100 pt-3">
                <span class="text-xs text-gray-500">Indikator diajukan</span>
                <span class="text-sm font-semibold text-gray-900">{{ $perIndikator->count() }}</span>
            </div>
        </div>

    </div>

    {{-- =========================================================
         3. DAFTAR INDIKATOR + BUKTI + USULAN AI
    ========================================================== --}}
    <div class="space-y-4">
        <h2 class="text-base font-bold text-gray-900">Detail per Indikator</h2>

        @forelse ($perIndikator as $baris)
            <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden">

                {{-- Kepala kartu indikator --}}
                <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 bg-gray-50/60 px-5 py-3">
                    <span class="inline-flex items-center rounded-md bg-[#7A1C1C] px-2 py-0.5 text-[11px] font-bold text-white">
                        {{ $baris['indikator'] ?? '—' }}
                    </span>
                    <span class="text-sm font-semibold text-gray-900">{{ $baris['nama'] }}</span>

                    @if ($baris['wajib'])
                        <span class="rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-700">Wajib</span>
                    @endif

                    <span class="ml-auto text-xs text-gray-500">
                        Bobot {{ $baris['bobot'] }} · klaim ★{{ $baris['bintang_diklaim'] ?? '—' }}
                        @if ($baris['tier_label'])
                            <span class="text-gray-400">({{ $baris['tier_label'] }})</span>
                        @endif
                    </span>
                </div>

                <div class="p-5 space-y-4">

                    {{-- Bukti dokumen --}}
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">
                            Bukti Dokumen ({{ $baris['bukti']->count() }})
                        </h3>

                        @forelse ($baris['bukti'] as $bukti)
                            <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 mb-1.5 last:mb-0">
                                <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z"/>
                                </svg>
                                <span class="truncate text-xs text-gray-700">{{ $bukti['nama'] }}</span>
                                <span class="shrink-0 text-[10px] text-gray-400">
                                    {{ $bukti['tahun'] ?: '—' }} · {{ number_format(($bukti['ukuran'] ?? 0) / 1024, 0) }} KB
                                </span>
                                <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-semibold
                                    {{ $bukti['status_ocr'] === 'berhasil' ? 'bg-emerald-50 text-emerald-700' : '' }}
                                    {{ $bukti['status_ocr'] === 'gagal' ? 'bg-red-50 text-red-700' : '' }}
                                    {{ $bukti['status_ocr'] === 'belum' ? 'bg-gray-100 text-gray-600' : '' }}">
                                    {{ $bukti['status_ocr'] }}
                                </span>
                                <a href="{{ $bukti['url'] }}" target="_blank" rel="noopener"
                                   class="shrink-0 text-[11px] font-semibold text-[#7A1C1C] hover:underline">
                                    Buka
                                </a>
                            </div>
                        @empty
                            <p class="rounded-lg border border-dashed border-gray-300 px-3 py-2 text-xs text-gray-400">
                                Belum ada bukti dokumen untuk indikator ini.
                            </p>
                        @endforelse
                    </div>

                    {{-- Usulan AI --}}
                    <div class="rounded-lg border border-indigo-100 bg-indigo-50/40 p-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-indigo-700 mb-2">
                            Usulan AI
                        </h3>

                        @if ($baris['usulan_ai'])
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-md bg-indigo-600 px-2 py-0.5 text-[11px] font-bold text-white">
                                    ★{{ $baris['usulan_ai']['bintang'] ?? '—' }}
                                </span>
                                <span class="text-xs text-indigo-900">
                                    keyakinan {{ number_format(($baris['usulan_ai']['keyakinan'] ?? 0) * 100) }}%
                                </span>
                                <span class="text-[10px] uppercase text-indigo-400">{{ $baris['usulan_ai']['mesin'] }}</span>
                            </div>
                            @if ($baris['usulan_ai']['ringkasan'])
                                <p class="mt-1.5 text-xs leading-relaxed text-indigo-900/80">
                                    {{ $baris['usulan_ai']['ringkasan'] }}
                                </p>
                            @endif
                        @else
                            <p class="text-xs text-indigo-900/60">
                                Belum ada usulan AI untuk indikator ini.
                            </p>
                        @endif
                    </div>

                    {{-- Keputusan verifikator --}}
                    <div class="rounded-lg border border-gray-200 bg-gray-50/50 p-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">
                            Keputusan Verifikator
                        </h3>

                        @if ($baris['keputusan'])
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-md bg-emerald-600 px-2 py-0.5 text-[11px] font-bold text-white">
                                    ★{{ $baris['keputusan']['bintang_final'] }} · skor {{ $baris['keputusan']['skor'] }}
                                </span>
                                @if ($baris['keputusan']['catatan'])
                                    <span class="text-xs text-gray-600">{{ $baris['keputusan']['catatan'] }}</span>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-gray-400">
                                Belum diputuskan.
                            </p>
                        @endif
                    </div>

                </div>

            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-5 py-10 text-center">
                <p class="text-sm text-gray-500">Pengajuan ini belum mengisi indikator apa pun.</p>
            </div>
        @endforelse
    </div>

    {{-- =========================================================
         4. CATATAN: keputusan lewat API
    ========================================================== --}}
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
        <p class="text-xs leading-relaxed text-amber-900">
            <span class="font-semibold">Human-in-the-loop:</span>
            keputusan akhir tetap di tangan verifikator, bukan AI.
            Tombol <span class="font-semibold">Terima / Tolak / Minta Revisi</span>
            tersedia di antrian setelah inovator mengirim pengajuan, dan akan
            memakai endpoint <code class="rounded bg-white px-1">POST /api/submissions/{{ $submission->id }}/decisions</code>.
        </p>
    </div>

</div>

@endsection
