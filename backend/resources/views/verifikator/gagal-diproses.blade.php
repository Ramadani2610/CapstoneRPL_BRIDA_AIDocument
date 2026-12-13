@extends('layouts.app')

@section('title', 'Gagal Diproses - SIGAP Inovasi')

@section('content')
<div class="space-y-6">
    <div>
        <a
            href="{{ route('verifikator.antrian-review') }}"
            class="mb-3 inline-flex items-center gap-1.5 text-sm text-slate-500 transition-colors hover:text-maroon"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke Pemrosesan AI
        </a>

        <h1 class="text-2xl font-bold text-slate-900">Ringkasan Gagal Diproses</h1>
        <p class="mt-1 text-sm text-slate-500">
            Rincian berkas yang gagal dibaca OCR dan job antrian analisis AI yang berhenti karena kendala teknis.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs text-slate-500">Total gagal</p>
            <p class="mt-1 text-3xl font-bold {{ $totalGagal > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ $totalGagal }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs text-slate-500">Berkas OCR gagal</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">
                {{ $items->where('jenis', 'ocr')->count() }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs text-slate-500">Job antrian gagal</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">
                {{ $items->where('jenis', 'job')->count() }}
            </p>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-dashed border-emerald-300 bg-emerald-50/40 px-6 py-12 text-center">
            <svg class="mx-auto mb-3 h-10 w-10 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 13 4 4L19 7"/>
            </svg>
            <p class="text-sm font-semibold text-emerald-900">Tidak ada pemrosesan yang gagal</p>
            <p class="mt-1 text-xs text-emerald-800/80">
                Semua berkas berhasil dibaca dan seluruh job antrian berjalan normal.
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel item gagal diproses">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Pengajuan</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Yang gagal</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Penyebab</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Waktu</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $item['judul'] }}</p>
                                    <p class="font-mono text-xs text-slate-400">{{ $item['kode'] }}</p>
                                </td>

                                <td class="px-5 py-3">
                                    <p class="text-xs font-medium text-slate-700">{{ $item['berkas'] }}</p>
                                    @if ($item['indikator'])
                                        <p class="text-xs text-slate-400">{{ $item['indikator'] }}</p>
                                    @endif
                                    <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item['jenis'] === 'ocr' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $item['jenis'] === 'ocr' ? 'OCR berkas' : ($item['percobaan'] ?? 'Job antrian') }}
                                    </span>
                                </td>

                                <td class="max-w-sm px-5 py-3 text-xs text-slate-600">
                                    {{ $item['error'] }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                    {{ $item['waktu'] }}
                                </td>

                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if ($item['url_review'])
                                            <a
                                                href="{{ $item['url_review'] }}"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition-colors hover:bg-brand-50 hover:text-maroon"
                                            >
                                                Review
                                            </a>
                                        @endif

                                        @if ($item['jenis'] === 'job')
                                            @if ($item['bisa_retry'] ?? true)
                                                <form method="POST" action="{{ route('verifikator.retry-job', ['id' => $item['id']]) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                                                    >
                                                        ↻ Coba Lagi
                                                    </button>
                                                </form>
                                            @else
                                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">
                                                    Batas percobaan tercapai
                                                </span>
                                            @endif
                                        @elseif ($item['url_review'])
                                            <a
                                                href="{{ $item['url_review'] }}"
                                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                                            >
                                                ↻ Proses Ulang
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
