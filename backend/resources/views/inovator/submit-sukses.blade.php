@extends('layouts.app')

@section('title', 'Pengajuan Terkirim — SIGAP Inovasi')

@section('content')
<div class="mx-auto max-w-2xl py-8">
    <div class="rounded-2xl border border-emerald-200 bg-white p-8 text-center shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
            <svg class="size-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <span class="mt-5 inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
            {{ $submission->kode }} · {{ ucfirst($submission->status) }}
        </span>

        <h1 class="mt-3 text-2xl font-bold text-ink">Pengajuan Berhasil Dikirim!</h1>
        <p class="mt-2 text-sm leading-relaxed text-muted">
            Pengajuan <span class="font-semibold text-ink">{{ $submission->judul }}</span> ({{ $submission->opd }}) sudah tercatat dan sedang menunggu proses verifikasi oleh tim BRIDA Kota Makassar.
        </p>

        @if ($submission->submitted_at)
            <p class="mt-3 text-xs text-muted">
                Dikirim pada {{ $submission->submitted_at->translatedFormat('d F Y, H:i') }}
            </p>
        @endif

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a
                href="{{ route('inovator.dashboard') }}"
                class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-600 px-5 text-sm font-medium text-white transition hover:bg-brand-700"
            >
                Kembali ke Dashboard
            </a>
            <a
                href="{{ route('inovator.show', $submission) }}"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-medium text-ink transition hover:bg-brand-50"
            >
                Lihat Detail Pengajuan
            </a>
            <a
                href="{{ route('inovator.riwayat', ['submission' => $submission->id]) }}"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-medium text-ink transition hover:bg-brand-50"
            >
                Pantau Riwayat Status
            </a>
        </div>
    </div>
</div>
@endsection
