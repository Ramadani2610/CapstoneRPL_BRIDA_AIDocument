@extends('layouts.app')

@section('title', 'Riwayat Status Pengajuan — SIGAP Inovasi')

@php
    $pengajuan_list = [
        [
            'id' => 0,
            'nama' => 'Makassar Sehat Mobile (MaSeMo)',
            'kode' => 'INV-2026-006',
            'status' => 'selesai',
            'statusLabel' => 'Disetujui',
            'dibuat' => '02 Jul 2026',
            'diperbarui' => '14 Jul 2026',
            'timeline' => [
                ['title' => 'Draft dibuat', 'actor' => 'Andi Pratama', 'time' => '02 Jul 2026, 10:14', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Pengajuan dikirim', 'actor' => 'Andi Pratama', 'time' => '05 Jul 2026, 15:40', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Review AI selesai', 'actor' => 'SIGAP-AI', 'time' => '05 Jul 2026, 15:52', 'tone' => 'proses', 'latest' => false, 'note' => 'Rekomendasi AI: 4 dari 5 dokumen terbaca, 1 dokumen perlu peninjauan manual.'],
                ['title' => 'Dikembalikan untuk perbaikan', 'actor' => 'Nurul Hidayah · Verifikator', 'time' => '08 Jul 2026, 09:20', 'tone' => 'revisi', 'latest' => false, 'note' => 'Mohon unggah ulang DPA yang memuat kode rekening kegiatan. Batas perbaikan 15 Juli 2026.'],
                ['title' => 'Dokumen perbaikan dikirim', 'actor' => 'Andi Pratama', 'time' => '11 Jul 2026, 13:05', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Review AI ulang selesai', 'actor' => 'SIGAP-AI', 'time' => '11 Jul 2026, 13:11', 'tone' => 'proses', 'latest' => false, 'note' => 'Seluruh dokumen berhasil dibaca. Skor kelengkapan naik dari 78 ke 94.'],
                ['title' => 'Pengajuan disetujui', 'actor' => 'Nurul Hidayah · Verifikator', 'time' => '14 Jul 2026, 10:02', 'tone' => 'selesai', 'latest' => true, 'note' => 'Seluruh dokumen valid. Inovasi tercatat dalam basis data inovasi daerah Kota Makassar.'],
            ],
        ],
        [
            'id' => 1,
            'nama' => 'Dashboard Command Center Penanganan Banjir',
            'kode' => 'INV-2026-005',
            'status' => 'proses',
            'statusLabel' => 'Sedang Diverifikasi',
            'dibuat' => '24 Jun 2026',
            'diperbarui' => '09 Jul 2026',
            'timeline' => [
                ['title' => 'Draft dibuat', 'actor' => 'Andi Pratama', 'time' => '24 Jun 2026, 08:31', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Pengajuan dikirim', 'actor' => 'Andi Pratama', 'time' => '28 Jun 2026, 14:02', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Review AI selesai', 'actor' => 'SIGAP-AI', 'time' => '28 Jun 2026, 14:09', 'tone' => 'proses', 'latest' => false, 'note' => 'Skor kelengkapan 91. Terdeteksi 2 indikator tanpa bukti pendukung.'],
                ['title' => 'Masuk antrian review verifikator', 'actor' => 'Sistem', 'time' => '09 Jul 2026, 09:15', 'tone' => 'proses', 'latest' => true, 'note' => 'Menunggu peninjauan Nurul Hidayah. Target keputusan 5 hari kerja.'],
            ],
        ],
        [
            'id' => 2,
            'nama' => 'Si-Lapor Sampah Lorong',
            'kode' => 'INV-2026-004',
            'status' => 'revisi',
            'statusLabel' => 'Perlu Perbaikan',
            'dibuat' => '12 Jun 2026',
            'diperbarui' => '02 Jul 2026',
            'timeline' => [
                ['title' => 'Draft dibuat', 'actor' => 'Andi Pratama', 'time' => '12 Jun 2026, 09:05', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Pengajuan dikirim', 'actor' => 'Andi Pratama', 'time' => '15 Jun 2026, 11:20', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Dikembalikan untuk perbaikan', 'actor' => 'Nurul Hidayah · Verifikator', 'time' => '02 Jul 2026, 16:44', 'tone' => 'revisi', 'latest' => true, 'note' => 'Surat pernyataan OPD belum ditandatangani. Batas perbaikan 20 Juli 2026.'],
            ],
        ],
        [
            'id' => 3,
            'nama' => 'E-Retribusi Pasar Terpadu',
            'kode' => 'INV-2026-003',
            'status' => 'selesai',
            'statusLabel' => 'Disetujui',
            'dibuat' => '18 Mei 2026',
            'diperbarui' => '11 Jun 2026',
            'timeline' => [
                ['title' => 'Draft dibuat', 'actor' => 'Andi Pratama', 'time' => '18 Mei 2026, 10:00', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Pengajuan dikirim', 'actor' => 'Andi Pratama', 'time' => '21 Mei 2026, 13:37', 'tone' => 'netral', 'latest' => false],
                ['title' => 'Pengajuan disetujui', 'actor' => 'Nurul Hidayah · Verifikator', 'time' => '11 Jun 2026, 09:48', 'tone' => 'selesai', 'latest' => true, 'note' => 'Dokumen lengkap tanpa catatan perbaikan.'],
            ],
        ],
        [
            'id' => 4,
            'nama' => 'Pelayanan KTP Keliling Terjadwal',
            'kode' => 'INV-2026-002',
            'status' => 'draft',
            'statusLabel' => 'Draft',
            'dibuat' => '06 Mei 2026',
            'diperbarui' => '06 Mei 2026',
            'timeline' => [
                ['title' => 'Draft dibuat', 'actor' => 'Andi Pratama', 'time' => '06 Mei 2026, 15:12', 'tone' => 'draft', 'latest' => true, 'note' => 'Belum dikirim. Menunggu kelengkapan dokumen anggaran.'],
            ],
        ],
    ];

    $badge_map = [
        'draft' => 'bg-status-draft text-status-draft-ink',
        'proses' => 'bg-status-proses text-status-proses-ink',
        'revisi' => 'bg-status-revisi text-status-revisi-ink',
        'selesai' => 'bg-status-selesai text-status-selesai-ink',
    ];

    $dot_map = [
        'netral' => 'bg-[#c2b9b9]',
        'draft' => 'bg-status-draft-ink',
        'proses' => 'bg-status-proses-ink',
        'revisi' => 'bg-status-revisi-ink',
        'selesai' => 'bg-status-selesai-ink',
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div>
        <div class="flex items-center gap-1.5 text-xs text-ink">
            <svg class="size-3.5 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
            </svg>
            <svg class="size-3.5 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7" />
            </svg>
            <span>Riwayat Status</span>
        </div>
        <h1 class="mt-2 text-2xl font-bold text-ink">Riwayat Status Pengajuan</h1>
        <p class="mt-1 text-sm text-muted">Jejak lengkap setiap perubahan status, dari draft hingga keputusan akhir.</p>
    </div>

    {{-- Pemilih pengajuan --}}
    <div class="flex flex-wrap gap-2">
        @foreach ($pengajuan_list as $index => $item)
            <button
                type="button"
                id="tab-btn-{{ $item['id'] }}"
                onclick="selectPengajuan( $item['id'])"
                class="riwayat-tab-btn rounded-full border px-3 py-1.5 text-xs transition {{ $index === 0 ? 'border-brand-600 bg-brand-50 font-medium text-brand-600' : 'border-line bg-white text-muted hover:border-brand-200 hover:text-brand-600' }}"
            >
                {{ $item['nama'] }}
            </button>
        @endforeach
    </div>

    {{-- Konten per pengajuan --}}
    @foreach ($pengajuan_list as $index => $item)
        @php
            $statusBadgeClass = $badge_map[$item['status']] ?? $badge_map['draft'];
            $isSelesai = $item['status'] === 'selesai';
        @endphp
        <div
            id="riwayat-panel-{{ $item['id'] }}"
            class="riwayat-panel grid gap-6 lg:grid-cols-3 {{ $index === 0 ? '' : 'hidden' }}"
        >
            {{-- Linimasa --}}
            <div class="lg:col-span-2">
                <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                    <h2 class="text-base font-semibold text-ink">Linimasa {{ $item['nama'] }}</h2>

                    <ol class="mt-5">
                        @foreach ($item['timeline'] as $tIndex => $tl)
                            @php
                                $dotClass = $dot_map[$tl['tone']] ?? $dot_map['netral'];
                                $latestTone = $tl['tone'] === 'netral' ? 'draft' : $tl['tone'];
                                $latestBadgeClass = $badge_map[$latestTone] ?? $badge_map['draft'];
                            @endphp
                            <li class="relative flex gap-4 pb-6 last:pb-0">
                                @if ($tIndex < count($item['timeline']) - 1)
                                    <span class="absolute left-[6px] top-6 h-full w-0.5 rounded-full bg-[#d8c9c9]" aria-hidden="true"></span>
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

            {{-- Ringkasan & Unduhan --}}
            <div class="space-y-4">
                <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                    <h2 class="text-sm font-semibold text-ink">Status saat ini</h2>
                    <div class="mt-3">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium {{ $statusBadgeClass }}">
                            {{ $item['statusLabel'] }}
                        </span>
                    </div>

                    <p class="mt-4 text-sm font-medium text-ink">{{ $item['nama'] }}</p>
                    <p class="text-xs text-muted">{{ $item['kode'] }}</p>

                    <dl class="mt-5 space-y-3 border-t border-line pt-4 text-xs">
                        <div class="flex items-center justify-between">
                            <dt class="text-muted">Jumlah perubahan</dt>
                            <dd class="font-medium text-ink">{{ count($item['timeline']) }} tahap</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-muted">Dibuat</dt>
                            <dd class="font-medium text-ink">{{ $item['dibuat'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-muted">Diperbarui</dt>
                            <dd class="font-medium text-ink">{{ $item['diperbarui'] }}</dd>
                        </div>
                    </dl>

                    <a
                        href="{{ route('inovator.dashboard') }}"
                        class="mt-5 flex h-10 w-full items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-4 text-sm font-medium text-ink transition hover:bg-brand-50"
                    >
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Lihat Detail Pengajuan
                    </a>
                </div>

                <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                    <h2 class="text-sm font-semibold text-ink">Unduhan</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li>
                            <button
                                type="button"
                                @if (!$isSelesai) disabled @endif
                                class="flex w-full items-center gap-2 text-left text-brand-600 hover:underline disabled:cursor-not-allowed disabled:text-muted disabled:no-underline"
                            >
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                Berita acara keputusan
                            </button>
                        </li>
                        <li>
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 text-left text-brand-600 hover:underline"
                            >
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                Ringkasan hasil verifikasi
                            </button>
                        </li>
                    </ul>
                    <p class="mt-4 flex items-start gap-2 text-xs text-muted">
                        <svg class="mt-0.5 size-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 7v5l3 2" />
                        </svg>
                        <span>Berkas keputusan tersedia setelah pengajuan disetujui, dan dapat diunduh 30 hari setelahnya.</span>
                    </p>
                </div>
            </div>
        </div>
    @endforeach
</div>

<script>
    function selectPengajuan(id) {
        document.querySelectorAll('.riwayat-panel').forEach(function (panel) {
            panel.classList.add('hidden');
        });

        document.querySelectorAll('.riwayat-tab-btn').forEach(function (btn) {
            btn.className = 'riwayat-tab-btn rounded-full border px-3 py-1.5 text-xs transition border-line bg-white text-muted hover:border-brand-200 hover:text-brand-600';
        });

        const targetPanel = document.getElementById('riwayat-panel-' + id);
        if (targetPanel) {
            targetPanel.classList.remove('hidden');
        }

        const activeBtn = document.getElementById('tab-btn-' + id);
        if (activeBtn) {
            activeBtn.className = 'riwayat-tab-btn rounded-full border px-3 py-1.5 text-xs transition border-brand-600 bg-brand-50 font-medium text-brand-600';
        }
    }
</script>
@endsection