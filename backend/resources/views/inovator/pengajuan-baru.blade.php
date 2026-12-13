@extends('layouts.app')

@section('title', 'Pengajuan Baru — SIGAP Inovasi')

@php
    $kategori_list = [
        'Tata Kelola Pemerintahan',
        'Pelayanan Publik',
        'Bentuk Inovasi Daerah Lainnya',
    ];

    $opd_suggestions = [
        'BRIDA Kota Makassar',
        'Dinas Komunikasi dan Informatika',
        'Dinas Kesehatan',
        'Dinas Pendidikan',
        'Dinas Perhubungan',
        'Dinas Lingkungan Hidup',
        'Dinas Pekerjaan Umum',
        'Dinas Perdagangan',
        'Dinas Kependudukan dan Pencatatan Sipil',
        'Dinas Sosial',
        'BAPPEDA Kota Makassar',
        'Inspektorat Daerah',
        'Sekretariat Daerah',
        'Kecamatan Tamalate',
        'Kecamatan Panakkukang',
    ];

    $defaultOpd = old('opd', auth()->user()->instansi ?? '');
@endphp

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-xs text-ink" aria-label="Breadcrumb">
                <a href="{{ route('inovator.dashboard') }}" class="text-muted hover:text-ink">Dashboard</a>
                <span class="text-muted">/</span>
                <span aria-current="page">Pengajuan Baru</span>
            </nav>
            <h1 class="mt-2 text-2xl font-bold text-ink">Buat Pengajuan Inovasi</h1>
            <p class="mt-1 text-sm text-muted">Isi profil inovasi &amp; rancang bangun sesuai pedoman IID Kemendagri 2026 untuk membuat draft, lalu lengkapi indikator dan berkas bukti.</p>
        </div>
    </div>

    {{-- Konten Utama & Sidebar Panduan IID --}}
    <form id="pengajuanForm" method="POST" action="{{ route('inovator.pengajuan.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf

        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-line bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-ink">Profil &amp; Rancang Bangun Inovasi</h2>

                <div class="mt-5 space-y-5">
                    <div>
                        <label for="judul" class="block text-sm font-medium text-ink">
                            Nama / Judul Inovasi <span class="text-status-revisi-ink">*</span>
                        </label>
                        <input
                            id="judul"
                            name="judul"
                            type="text"
                            required
                            minlength="3"
                            value="{{ old('judul') }}"
                            placeholder="Contoh: Sistem Layanan Perizinan Terpadu Satu Pintu"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-slate-400 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                        >
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="kategori" class="block text-sm font-medium text-ink">
                                Bentuk / Kategori Inovasi
                            </label>
                            <select
                                id="kategori"
                                name="kategori"
                                class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                            >
                                <option value="">Pilih kategori</option>
                                @foreach ($kategori_list as $item)
                                    <option value="{{ $item }}" @selected(old('kategori') === $item)>{{ $item }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="tahun" class="block text-sm font-medium text-ink">
                                Tahun Penilaian IID
                            </label>
                            <input
                                id="tahun"
                                name="tahun"
                                type="number"
                                min="2020"
                                max="2100"
                                value="{{ old('tahun', now()->year) }}"
                                class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                            >
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="deskripsi" class="block text-sm font-medium text-ink">
                                Rancang Bangun &amp; Pokok Perubahan
                            </label>
                            <span id="wordCountBadge" class="inline-flex rounded-full bg-status-draft px-2.5 py-0.5 text-xs font-medium text-status-draft-ink">
                                0 / 300 kata (anjuran IID)
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            Uraikan secara ringkas &amp; terstruktur: dasar hukum, permasalahan (makro/mikro), isu strategis, metode pembaharuan (sebelum vs sesudah), keunggulan, dan cara kerja/tahapan inovasi.
                        </p>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="8"
                            maxlength="10000"
                            placeholder="1. Dasar Hukum: ...&#10;2. Permasalahan (Makro & Mikro): ...&#10;3. Isu Strategis: ...&#10;4. Metode Pembaharuan (Sebelum vs Sesudah): ...&#10;5. Keunggulan & Kebaharuan: ...&#10;6. Cara Kerja / Tahapan Inovasi: ..."
                            class="mt-2 w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm leading-relaxed text-ink placeholder:text-slate-400 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                        >{{ old('deskripsi') }}</textarea>
                    </div>
                </div>

                <h3 class="mt-8 text-base font-semibold text-ink">Pengusul &amp; Perangkat Daerah</h3>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="nama_inovator" class="block text-sm font-medium text-ink">
                            Nama Inovator / Akun Pengaju
                        </label>
                        <input
                            id="nama_inovator"
                            type="text"
                            value="{{ auth()->user()->name ?? '' }}"
                            readonly
                            aria-describedby="nama_inovator_help"
                            class="mt-2 h-10 w-full cursor-not-allowed rounded-lg border border-line bg-canvas px-3 text-sm text-muted focus:outline-none"
                        >
                        <p id="nama_inovator_help" class="mt-1 text-xs text-muted">Otomatis diambil dari akun yang sedang masuk.</p>
                    </div>

                    <div>
                        <label for="opd" class="block text-sm font-medium text-ink">
                            Perangkat Daerah (OPD / Unit Kerja) <span class="text-status-revisi-ink">*</span>
                        </label>
                        <input
                            id="opd"
                            name="opd"
                            type="text"
                            list="daftarOpd"
                            required
                            value="{{ $defaultOpd }}"
                            placeholder="Pilih atau ketik nama OPD / Kecamatan / Puskesmas / Sekolah"
                            class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-slate-400 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                        >
                        <datalist id="daftarOpd">
                            @foreach ($opd_suggestions as $item)
                                <option value="{{ $item }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <a
                    href="{{ route('inovator.dashboard') }}"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-line bg-white px-4 text-sm font-medium text-ink transition hover:bg-brand-50"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg bg-maroon px-5 text-sm font-semibold text-white transition hover:bg-maroon-hover"
                >
                    Simpan Draft &amp; Lanjut Pilih Indikator
                </button>
            </div>
        </div>

        {{-- Sidebar Panduan Resmi IID 2026 --}}
        <aside class="space-y-4">
            <div class="rounded-xl border border-line bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink">Kelengkapan Profil</h2>
                    <span id="badgeKelengkapan" class="inline-flex items-center rounded-full bg-status-draft px-3 py-1 text-xs font-medium text-status-draft-ink">
                        0/4
                    </span>
                </div>

                <ul class="mt-4 space-y-3 text-sm text-ink">
                    <li id="chk-judul" class="flex items-start gap-2">
                        <span class="chk-icon mt-0.5 text-line" aria-hidden="true">✓</span>
                        <span>Judul inovasi (min. 3 karakter)</span>
                    </li>
                    <li id="chk-kategori" class="flex items-start gap-2">
                        <span class="chk-icon mt-0.5 text-line" aria-hidden="true">✓</span>
                        <span>Bentuk / kategori inovasi</span>
                    </li>
                    <li id="chk-opd" class="flex items-start gap-2">
                        <span class="chk-icon mt-0.5 text-line" aria-hidden="true">✓</span>
                        <span>Perangkat daerah pengusul</span>
                    </li>
                    <li id="chk-deskripsi" class="flex items-start gap-2">
                        <span class="chk-icon mt-0.5 text-line" aria-hidden="true">✓</span>
                        <span>Rancang bangun ≥ 300 kata (anjuran IID)</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-line bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-ink">Catatan Pedoman IID 2026</h2>
                <ul class="mt-3 list-disc space-y-2 pl-4 text-xs leading-relaxed text-muted">
                    <li>Semua kategori inovasi dinilai dengan <strong class="text-ink">20 indikator kematangan IID</strong> (19 indikator dokumen diproses sistem, 1 indikator video diverifikasi manual).</li>
                    <li>Terdapat <strong class="text-ink">4 indikator wajib dokumen</strong>: #21 Regulasi, #23 Dukungan Anggaran, #28 Jejaring Inovasi, dan #36 Kemanfaatan.</li>
                    <li>Inovasi yang diukur indeksnya adalah tahap <strong class="text-ink">Penerapan</strong> dalam rentang kematangan 2 tahun terakhir.</li>
                </ul>
            </div>
        </aside>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const judulEl = document.getElementById('judul');
    const kategoriEl = document.getElementById('kategori');
    const opdEl = document.getElementById('opd');
    const deskripsiEl = document.getElementById('deskripsi');
    const wordBadge = document.getElementById('wordCountBadge');
    const badgeKelengkapan = document.getElementById('badgeKelengkapan');

    function setCheck(id, ok) {
        const icon = document.querySelector(`#${id} .chk-icon`);
        if (!icon) return;
        icon.classList.toggle('text-status-selesai-ink', ok);
        icon.classList.toggle('font-bold', ok);
        icon.classList.toggle('text-line', !ok);
    }

    function countWords(text) {
        const clean = text.trim();
        return clean === '' ? 0 : clean.split(/\s+/).length;
    }

    function update() {
        const okJudul = (judulEl?.value || '').trim().length >= 3;
        const okKategori = (kategoriEl?.value || '') !== '';
        const okOpd = (opdEl?.value || '').trim().length >= 2;
        const words = countWords(deskripsiEl?.value || '');
        const okDesk = words >= 300;

        setCheck('chk-judul', okJudul);
        setCheck('chk-kategori', okKategori);
        setCheck('chk-opd', okOpd);
        setCheck('chk-deskripsi', okDesk);

        if (wordBadge) {
            wordBadge.textContent = `${words} / 300 kata (anjuran IID)`;
            wordBadge.className = okDesk
                ? 'inline-flex rounded-full bg-status-selesai px-2.5 py-0.5 text-xs font-medium text-status-selesai-ink'
                : 'inline-flex rounded-full bg-status-draft px-2.5 py-0.5 text-xs font-medium text-status-draft-ink';
        }

        const total = [okJudul, okKategori, okOpd, okDesk].filter(Boolean).length;
        if (badgeKelengkapan) {
            badgeKelengkapan.textContent = `${total}/4`;
            badgeKelengkapan.className = total === 4
                ? 'inline-flex items-center rounded-full bg-status-selesai px-3 py-1 text-xs font-medium text-status-selesai-ink'
                : 'inline-flex items-center rounded-full bg-status-draft px-3 py-1 text-xs font-medium text-status-draft-ink';
        }
    }

    [judulEl, kategoriEl, opdEl, deskripsiEl].forEach((el) => {
        el?.addEventListener('input', update);
        el?.addEventListener('change', update);
    });
    update();
});
</script>
@endsection
