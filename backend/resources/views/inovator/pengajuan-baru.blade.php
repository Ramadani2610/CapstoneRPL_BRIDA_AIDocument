@extends('layouts.app')

@section('title', 'Pengajuan Baru — SIGAP Inovasi')

@php
    $steps = [
        ['no' => 1, 'label' => 'Info Dasar'],
        ['no' => 2, 'label' => 'Pilih Indikator'],
        ['no' => 3, 'label' => 'Upload Dokumen'],
        ['no' => 4, 'label' => 'Tinjau & Kirim'],
    ];

    $kategori_list = [
        'Pilih kategori',
        'Tata Kelola Pemerintahan',
        'Pelayanan Publik',
        'Bentuk Inovasi Daerah Lainnya',
    ];

    $opd_list = [
        'Pilih OPD',
        'BRIDA Kota Makassar',
        'Dinas Komunikasi dan Informatika',
        'Dinas Kesehatan',
        'Dinas Pendidikan',
        'Dinas Perhubungan',
        'Dinas Lingkungan Hidup',
        'Dinas Pekerjaan Umum',
        'Dinas Perdagangan',
        'Dinas Kependudukan dan Pencatatan Sipil',
        'Kecamatan Tamalate',
        'Kecamatan Panakkukang',
    ];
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
                <span>Pengajuan Baru</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold text-ink">Buat Pengajuan Inovasi</h1>
            <p class="mt-1 text-sm text-muted">Isi informasi dasar inovasi. Perubahan tersimpan otomatis sebagai draft.</p>
        </div>

        <span class="inline-flex items-center gap-2 rounded-full bg-canvas px-3 py-1.5 text-xs text-muted">
            <span class="size-2 rounded-full bg-status-proses-ink"></span>
            Tersimpan sebagai Draft
        </span>
    </div>

    {{-- Stepper --}}
    <div class="rounded-xl border border-line bg-white px-5 py-4 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
        <ol class="flex items-center overflow-x-auto">
            @foreach ($steps as $index => $step)
                @php
                    $active = $step['no'] === 1;
                @endphp
                <li class="flex items-center {{ $index < count($steps) - 1 ? 'flex-1' : '' }}">
                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-lg text-left"
                    >
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $active ? 'bg-brand-600 text-white' : 'bg-canvas text-muted' }}">
                            {{ $step['no'] }}
                        </span>
                        <span class="whitespace-nowrap text-sm {{ $active ? 'font-semibold text-ink' : 'text-muted' }}">
                            {{ $step['label'] }}
                        </span>
                    </button>
                    @if ($index < count($steps) - 1)
                        <span class="mx-4 h-px min-w-6 flex-1 bg-[#ded3d3]"></span>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Konten Utama & Sidebar --}}
    <form method="POST" action="{{ route('inovator.pengajuan.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf

        <div class="space-y-6 lg:col-span-2">
            {{-- Informasi Inovasi --}}
            <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                <h2 class="text-base font-semibold text-ink">Informasi Inovasi</h2>

                <div class="mt-5 space-y-5">
                    <div>
                        <label for="judul" class="block text-sm font-medium text-ink">
                            Judul Inovasi <span class="text-status-revisi-ink">*</span>
                        </label>
                        <input
                            id="judul"
                            name="judul"
                            type="text"
                            oninput="updateKelengkapan()"
                            placeholder="Contoh: Lorong Wisata Digital Makassar"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-[#9ca3af] focus:border-brand-400 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="kategori" class="block text-sm font-medium text-ink">
                            Kategori <span class="text-status-revisi-ink">*</span>
                        </label>
                        <select
                            id="kategori"
                            name="kategori"
                            onchange="updateKelengkapan()"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:border-brand-400 focus:outline-none"
                        >
                            @foreach ($kategori_list as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tanggal_uji_coba" class="block text-sm font-medium text-ink">
                            Tanggal Mulai Uji Coba
                        </label>
                        <span class="mt-1 block text-xs text-muted">Digunakan untuk indikator kecepatan inovasi.</span>
                        <input
                            id="tanggal_uji_coba"
                            name="tanggal_uji_coba"
                            type="date"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:border-brand-400 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="deskripsi" class="block text-sm font-medium text-ink">
                            Deskripsi Inovasi <span class="text-status-revisi-ink">*</span>
                        </label>
                        <span id="deskripsiHint" class="mt-1 block text-xs text-muted">
                            0/1000 karakter · jelaskan masalah, solusi, dan dampak.
                        </span>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="5"
                            maxlength="1000"
                            oninput="updateKelengkapan()"
                            class="mt-2 w-full rounded-lg border border-line bg-white px-3 py-2 text-sm text-ink placeholder:text-[#9ca3af] focus:border-brand-400 focus:outline-none"
                        ></textarea>
                    </div>
                </div>

                <h3 class="mt-8 text-base font-semibold text-ink">Inovator</h3>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="nama_inovator" class="block text-sm font-medium text-ink">
                            Nama Inovator / Tim <span class="text-status-revisi-ink">*</span>
                        </label>
                        <input
                            id="nama_inovator"
                            name="nama_inovator"
                            type="text"
                            oninput="updateKelengkapan()"
                            placeholder="Nama penanggung jawab inovasi"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-[#9ca3af] focus:border-brand-400 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="opd" class="block text-sm font-medium text-ink">
                            Perangkat Daerah (OPD) <span class="text-status-revisi-ink">*</span>
                        </label>
                        <select
                            id="opd"
                            name="opd"
                            onchange="updateKelengkapan()"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:border-brand-400 focus:outline-none"
                        >
                            @foreach ($opd_list as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Info Pendukung --}}
            <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                <h2 class="text-base font-semibold text-ink">
                    Info Pendukung <span class="text-sm font-normal text-muted">(opsional)</span>
                </h2>

                <div class="mt-5 space-y-5">
                    <div>
                        <label for="tautan_video" class="block text-sm font-medium text-ink">
                            Tautan Video / Dokumentasi
                        </label>
                        <input
                            id="tautan_video"
                            name="tautan_video"
                            type="text"
                            placeholder="https://"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-[#9ca3af] focus:border-brand-400 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="catatan_tambahan" class="block text-sm font-medium text-ink">
                            Catatan Tambahan
                        </label>
                        <textarea
                            id="catatan_tambahan"
                            name="catatan_tambahan"
                            rows="3"
                            placeholder="Informasi lain yang membantu verifikator memahami inovasi"
                            class="mt-2 w-full rounded-lg border border-line bg-white px-3 py-2 text-sm text-ink placeholder:text-[#9ca3af] focus:border-brand-400 focus:outline-none"
                        ></textarea>
                    </div>
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-line bg-white px-4 text-sm font-medium text-ink transition hover:bg-brand-50"
                >
                    Simpan Draft
                </button>

                <a
                    id="btnLanjutIndikator"
                    href="{{ route('inovator.dashboard') }}"
                    class="pointer-events-none inline-flex h-10 items-center justify-center rounded-lg bg-brand-600 px-4 text-sm font-medium text-white opacity-50 transition hover:bg-brand-700"
                >
                    Lanjut Pilih Indikator
                </a>
            </div>
        </div>

        {{-- Sidebar Kelengkapan & Panduan --}}
        <div class="space-y-4">
            <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink">Kelengkapan Info Dasar</h2>
                    <span id="badgeKelengkapan" class="inline-flex items-center rounded-full bg-status-draft px-3 py-1 text-xs font-medium text-status-draft-ink">
                        0/5
                    </span>
                </div>

                <ul class="mt-4 space-y-3">
                    <li id="chk-judul" class="flex items-start gap-2 text-sm text-ink">
                        <svg class="chk-icon mt-0.5 size-4 shrink-0 text-line" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Judul inovasi (min. 10 karakter)</span>
                    </li>
                    <li id="chk-kategori" class="flex items-start gap-2 text-sm text-ink">
                        <svg class="chk-icon mt-0.5 size-4 shrink-0 text-line" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Kategori inovasi</span>
                    </li>
                    <li id="chk-deskripsi" class="flex items-start gap-2 text-sm text-ink">
                        <svg class="chk-icon mt-0.5 size-4 shrink-0 text-line" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Deskripsi (min. 50 karakter)</span>
                    </li>
                    <li id="chk-nama" class="flex items-start gap-2 text-sm text-ink">
                        <svg class="chk-icon mt-0.5 size-4 shrink-0 text-line" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Nama inovator atau tim</span>
                    </li>
                    <li id="chk-opd" class="flex items-start gap-2 text-sm text-ink">
                        <svg class="chk-icon mt-0.5 size-4 shrink-0 text-line" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Perangkat daerah pengusul</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">
                <p class="text-sm text-muted">
                    Kategori menentukan indikator yang relevan. Pilih
                    <span class="font-medium text-ink">Tata Kelola Pemerintahan</span> untuk inovasi internal, dan
                    <span class="font-medium text-ink">Pelayanan Publik</span> untuk layanan langsung ke warga.
                </p>
            </div>
        </div>
    </form>
</div>

<script>
    function setCheckState(elementId, ok) {
        const li = document.getElementById(elementId);
        if (!li) return;
        const icon = li.querySelector('.chk-icon');
        if (!icon) return;

        if (ok) {
            icon.classList.remove('text-line');
            icon.classList.add('text-status-selesai-ink');
        } else {
            icon.classList.remove('text-status-selesai-ink');
            icon.classList.add('text-line');
        }
    }

    function updateKelengkapan() {
        const judul = (document.getElementById('judul')?.value || '').trim();
        const kategori = document.getElementById('kategori')?.value || '';
        const deskripsi = (document.getElementById('deskripsi')?.value || '').trim();
        const nama = (document.getElementById('nama_inovator')?.value || '').trim();
        const opd = document.getElementById('opd')?.value || '';

        const okJudul = judul.length >= 10;
        const okKategori = kategori !== '' && kategori !== 'Pilih kategori';
        const okDeskripsi = deskripsi.length >= 50;
        const okNama = nama.length > 0;
        const okOpd = opd !== '' && opd !== 'Pilih OPD';

        setCheckState('chk-judul', okJudul);
        setCheckState('chk-kategori', okKategori);
        setCheckState('chk-deskripsi', okDeskripsi);
        setCheckState('chk-nama', okNama);
        setCheckState('chk-opd', okOpd);

        const hint = document.getElementById('deskripsiHint');
        if (hint) {
            hint.textContent = `${deskripsi.length}/1000 karakter · jelaskan masalah, solusi, dan dampak.`;
        }

        const totalOk = [okJudul, okKategori, okDeskripsi, okNama, okOpd].filter(Boolean).length;
        const badge = document.getElementById('badgeKelengkapan');
        if (badge) {
            badge.textContent = `${totalOk}/5`;
            if (totalOk === 5) {
                badge.className = 'inline-flex items-center rounded-full bg-status-selesai px-3 py-1 text-xs font-medium text-status-selesai-ink';
            } else {
                badge.className = 'inline-flex items-center rounded-full bg-status-draft px-3 py-1 text-xs font-medium text-status-draft-ink';
            }
        }

        const btn = document.getElementById('btnLanjutIndikator');
        if (btn) {
            if (totalOk === 5) {
                btn.classList.remove('pointer-events-none', 'opacity-50');
            } else {
                btn.classList.add('pointer-events-none', 'opacity-50');
            }
        }
    }
</script>
@endsection