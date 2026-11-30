@extends('layouts.app')

@section('title', 'Dashboard Inovator — SIGAP Inovasi')

@php
    $nama_inovator = auth()->user()->name ?? 'Andi Pratama';
    $first_name = explode(' ', trim($nama_inovator))[0] ?? 'Andi';

    $status_badge = [
        'draft' => ['label' => 'Draft', 'class' => 'bg-status-draft text-status-draft-ink'],
        'proses' => ['label' => 'Dalam Proses Verifikasi', 'class' => 'bg-status-proses text-status-proses-ink'],
        'revisi' => ['label' => 'Perlu Perbaikan', 'class' => 'bg-status-revisi text-status-revisi-ink'],
        'selesai' => ['label' => 'Disetujui', 'class' => 'bg-status-selesai text-status-selesai-ink'],
    ];

    $pengajuan = [
        ['id' => 'INV-2026-014', 'title' => 'Lorong Wisata Digital Makassar', 'category' => 'Pelayanan Publik', 'date' => '25 Sep 2026', 'status' => 'draft', 'done' => 1, 'total' => 3],
        ['id' => 'INV-2026-011', 'title' => 'Makassar Sehat Mobile (MaSeMo)', 'category' => 'Pelayanan Publik', 'date' => '18 Sep 2026', 'status' => 'revisi', 'done' => 4, 'total' => 4],
        ['id' => 'INV-2026-009', 'title' => 'Dashboard Command Center Penanganan Banjir', 'category' => 'Tata Kelola Pemerintahan', 'date' => '20 Sep 2026', 'status' => 'proses', 'done' => 5, 'total' => 5],
        ['id' => 'INV-2026-012', 'title' => 'Si-Lapor Sampah Lorong', 'category' => 'Pelayanan Publik', 'date' => '22 Sep 2026', 'status' => 'proses', 'done' => 3, 'total' => 3],
        ['id' => 'INV-2026-006', 'title' => 'E-Retribusi Pasar Terpadu', 'category' => 'Tata Kelola Pemerintahan', 'date' => '14 Jul 2026', 'status' => 'selesai', 'done' => 4, 'total' => 4],
        ['id' => 'INV-2026-002', 'title' => 'Pelayanan KTP Keliling Terjadwal', 'category' => 'Pelayanan Publik', 'date' => '02 Jun 2026', 'status' => 'selesai', 'done' => 3, 'total' => 3],
    ];

    $counts = ['draft' => 0, 'proses' => 0, 'revisi' => 0, 'selesai' => 0];
    foreach ($pengajuan as $item) {
        $counts[$item['status']]++;
    }
@endphp

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-xs text-ink">
                <svg class="size-3.5 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
                <svg class="size-3.5 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7" />
                </svg>
                <span>Dashboard</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold text-ink">Selamat datang, {{ $first_name }}</h1>
            <p class="mt-1 text-sm text-muted">Pantau progres pengajuan inovasi Anda dan lengkapi dokumen yang diminta verifikator.</p>
        </div>

        <a
            href="{{ route('inovator.pengajuan.baru') }}"
            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-4 text-sm font-medium text-white transition hover:bg-brand-700"
        >
            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Buat Pengajuan Inovasi Baru
        </a>
    </div>

    {{-- Pemberitahuan perbaikan dokumen --}}
    @if ($counts['revisi'] > 0)
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-status-revisi-ink/15 bg-status-revisi/50 px-4 py-4">
            <div class="flex items-start gap-4">
                <svg class="mt-0.5 size-5 shrink-0 text-status-revisi-ink" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4m0 4h.01" />
                </svg>
                <div>
                    <p class="text-sm font-semibold text-status-revisi-ink">{{ $counts['revisi'] }} pengajuan perlu perbaikan</p>
                    <p class="mt-1 text-sm text-brand-900/70">
                        Verifikator meminta revisi dokumen pada “Makassar Sehat Mobile (MaSeMo)”. Batas perbaikan 3 Okt 2026.
                    </p>
                </div>
            </div>

            <a
                href="{{ route('inovator.riwayat') }}"
                class="inline-flex h-8 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 text-xs font-medium text-white transition hover:bg-brand-700"
            >
                Perbaiki sekarang
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6l6 6-6 6" />
                </svg>
            </a>
        </div>
    @endif

    {{-- Ringkasan status pengajuan --}}
    <div class="flex flex-col divide-y divide-line overflow-hidden rounded-xl border border-line bg-white shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)] md:flex-row md:divide-x md:divide-y-0">
        <div class="flex-1 px-5 py-5">
            <p class="text-xs font-medium text-muted">Draft</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-ink">{{ $counts['draft'] }}</p>
            <p class="mt-3 text-xs text-muted">Belum dikirim</p>
        </div>
        <div class="flex-1 px-5 py-5">
            <p class="text-xs font-medium text-muted">Dalam Proses Verifikasi</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-ink">{{ $counts['proses'] }}</p>
            <p class="mt-3 text-xs text-muted">Sedang ditinjau</p>
        </div>
        <div class="flex-1 px-5 py-5">
            <p class="text-xs font-medium text-muted">Perlu Perbaikan</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-status-revisi-ink">{{ $counts['revisi'] }}</p>
            <p class="mt-3 text-xs text-muted">Butuh tindakan Anda</p>
        </div>
        <div class="flex-1 px-5 py-5">
            <p class="text-xs font-medium text-muted">Disetujui</p>
            <p class="mt-2 text-[30px] font-bold leading-none text-ink">{{ $counts['selesai'] }}</p>
            <p class="mt-3 text-xs text-muted">Tahun 2026</p>
        </div>
    </div>

    {{-- Daftar pengajuan --}}
    <div class="overflow-hidden rounded-xl border border-line bg-white shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line px-5 py-4">
            <h2 class="text-base font-semibold text-ink">Daftar Pengajuan</h2>
            <div class="relative w-full max-w-xs">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35" />
                </svg>
                <input
                    id="searchPengajuan"
                    type="search"
                    oninput="filterPengajuan()"
                    placeholder="Cari judul atau ID pengajuan"
                    class="h-10 w-full rounded-lg border border-line bg-white pl-9 pr-3 text-sm text-ink placeholder:text-[#9ca3af] focus:border-brand-400 focus:outline-none"
                >
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left">
                <thead class="bg-canvas/60 text-xs font-semibold text-muted">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Judul Inovasi</th>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Kelengkapan Dokumen</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody id="pengajuanTableBody" class="divide-y divide-line">
                    @foreach ($pengajuan as $item)
                        @php
                            $badge = $status_badge[$item['status']];
                            $percent = $item['total'] > 0 ? round(($item['done'] / $item['total']) * 100) : 0;
                            $complete = $item['total'] > 0 && $item['done'] >= $item['total'];
                            $progressColor = $complete ? 'bg-status-fill' : 'bg-brand-600';
                            $searchText = strtolower($item['title'] . ' ' . $item['id'] . ' ' . $item['category']);
                        @endphp
                        <tr class="pengajuan-row hover:bg-brand-50/40" data-search="{{ $searchText }}">
                            <td class="px-4 py-4">
                                <p class="text-sm font-medium text-ink">{{ $item['title'] }}</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $item['id'] }} · {{ $item['category'] }}
                                </p>
                            </td>
                            <td class="px-4 py-4 text-sm text-ink">{{ $item['date'] }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-status-track">
                                        <div
                                            class="progress-bar-fill h-1.5 rounded-full {{ $progressColor }}"
                                            data-width="{{ $percent }}"
                                        ></div>
                                    </div>
                                    <span class="text-xs text-muted">
                                        {{ $item['done'] }}/{{ $item['total'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" title="Lihat detail" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink">
                                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    <a href="{{ route('inovator.pengajuan.baru') }}" title="Ubah pengajuan" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink">
                                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </a>

                                    @if ($item['status'] === 'draft')
                                        <button type="button" title="Hapus draft" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-status-revisi-ink">
                                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    @else
                                        <a href="{{ route('inovator.riwayat') }}" title="Lihat riwayat" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink">
                                            <svg viewBox="0 0 16 16" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 8C2 11.3137 4.68629 14 8 14C11.3137 14 14 11.3137 14 8C14 4.68629 11.3137 2 8 2C6.32263 2.00631 4.71265 2.66082 3.50667 3.82667L2 5.33333" />
                                                <path d="M2 2V5.33H5.33" />
                                                <path d="M8 4.67V8.00571L10.67 9.34" />
                                            </svg>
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
</div>

<script>
    function filterPengajuan() {
        const input = document.getElementById('searchPengajuan');
        const query = (input ? input.value : '').trim().toLowerCase();
        document.querySelectorAll('.pengajuan-row').forEach(function (row) {
            const hay = row.getAttribute('data-search') || '';
            row.style.display = hay.includes(query) ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.progress-bar-fill').forEach(function (bar) {
            const w = bar.getAttribute('data-width') || '0';
            bar.style.width = w + '%';
        });
    });
</script>
@endsection