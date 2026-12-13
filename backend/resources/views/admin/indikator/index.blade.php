@extends('layouts.app')

@section('title', 'Indikator & Parameter — Admin')

@php
    $tahun = $tahun ?? now()->year;
    $daftarTahun = $daftarTahun ?? collect([$tahun]);
    $predikats = $predikats ?? collect();

    $indikatorPayloads = $indikators->mapWithKeys(fn ($ind) => [
        $ind->kode => [
            'kode' => $ind->kode,
            'nama' => $ind->nama,
            'deskripsi' => $ind->deskripsi ?? '',
            'bobot' => (int) $ind->bobot,
            'tipe_bukti' => $ind->tipe_bukti === 'gambar' ? 'foto' : (string) $ind->tipe_bukti,
            'wajib' => (bool) $ind->wajib,
            'dalam_scope' => (bool) $ind->dalam_scope,
            'update_url' => route('admin.indikator.update', ['indicator' => $ind->kode]),
        ],
    ]);

    $tierPayloads = $indikators->flatMap(fn ($ind) => $ind->tiers->map(fn ($t) => [
        'id' => $t->id,
        'kode' => $ind->kode,
        'bintang' => $t->bintang,
        'label' => $t->label,
        'deskripsi_bukti' => $t->deskripsi_bukti ?? '',
        'update_url' => route('admin.indikator.tier.update', ['indicator' => $ind->kode, 'tier' => $t->id]),
    ]))->keyBy('id');

    $predikatPayloads = $predikats->mapWithKeys(fn ($p) => [
        $p->id => [
            'id' => $p->id,
            'nama_predikat' => $p->nama_predikat,
            'skor_min' => (float) $p->skor_min,
            'skor_max' => (float) $p->skor_max,
            'update_url' => route('admin.predikat.web.update', $p),
            'delete_url' => route('admin.predikat.web.delete', $p),
        ],
    ]);
@endphp

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 hover:text-maroon">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3v-6h6v6h3a1 1 0 001-1V10"/>
            </svg>
            <span>Dashboard</span>
        </a>
        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="font-medium text-slate-700" aria-current="page">Indikator &amp; Parameter</span>
    </nav>

    {{-- Heading + Pemilih Tahun --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Indikator, Rubrik &amp; Ambang Predikat IID {{ $tahun }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                Referensi standar indikator penilaian inovasi daerah menurut Panduan Inovasi BRIDA (IID Kemendagri). {{ $indikators->count() }} indikator terdaftar.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.indikator.index') }}" class="flex items-center gap-2">
                <label for="tahunFilter" class="text-xs font-medium text-slate-500">Tahun Rubrik:</label>
                <select id="tahunFilter" name="tahun" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 focus:border-maroon focus:outline-none">
                    @foreach ($daftarTahun as $th)
                        <option value="{{ $th }}" @selected((int) $th === (int) $tahun)>{{ $th }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" data-dialog-open="salinTahunModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:border-maroon hover:text-maroon">
                + Buat / Salin Tahun Baru
            </button>
        </div>
    </div>

    {{-- Layout 2 panel indikator --}}
    <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
        <aside class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 p-4">
                <search>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                            <path d="M21 21l-4.35-4.35" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                        <label for="indikatorSearch" class="sr-only">Cari indikator</label>
                        <input
                            id="indikatorSearch"
                            type="search"
                            placeholder="Cari indikator"
                            class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                        />
                    </div>
                </search>
            </div>

            <ul id="indikatorList" class="flex-1 divide-y divide-slate-100 overflow-y-auto">
                @foreach ($indikators as $i => $ind)
                    <li data-kode="{{ $ind->kode }}" data-search="{{ strtolower($ind->kode . ' ' . $ind->nama) }}">
                        <button
                            type="button"
                            data-select-indikator="{{ $ind->kode }}"
                            class="indikator-item w-full cursor-pointer border-l-4 px-4 py-3 text-left transition {{ $i === 0 ? 'border-maroon bg-brand-50' : 'border-transparent hover:bg-slate-50' }}"
                        >
                            <div class="flex items-start gap-3">
                                <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-mono font-semibold text-slate-600">
                                    {{ $ind->kode }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-slate-800">{{ $ind->nama }}</p>
                                    <p class="mt-1 flex items-center gap-1 text-xs text-slate-500">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $ind->aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        Bobot {{ $ind->bobot }} · {{ $ind->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </p>
                                </div>
                            </div>
                        </button>
                    </li>
                @endforeach
            </ul>

            <div id="emptyState" class="hidden p-6 text-center text-sm text-slate-500">
                Tidak ada indikator yang cocok.
            </div>
        </aside>

        {{-- Detail panels --}}
        <div id="detailWrapper">
            @foreach ($indikators as $i => $ind)
                <section
                    id="detail-{{ $ind->kode }}"
                    class="indikator-detail rounded-2xl border border-slate-200 bg-white {{ $i === 0 ? '' : 'hidden' }}"
                >
                    <div class="border-b border-slate-100 p-6">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-mono font-semibold text-slate-600">
                                    #{{ $ind->kode }}
                                </span>
                                @if ($ind->wajib)
                                    <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Wajib</span>
                                @endif
                                <span class="flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $ind->aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $ind->aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $ind->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <button
                                type="button"
                                data-edit-indikator="{{ $ind->kode }}"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 hover:text-maroon"
                            >
                                Edit Indikator
                            </button>
                        </div>
                        <h2 class="text-xl font-semibold text-slate-900">{{ $ind->nama }}</h2>
                        @if ($ind->deskripsi)
                            <p class="mt-2 text-sm text-slate-600">{{ $ind->deskripsi }}</p>
                        @endif
                    </div>

                    <div class="space-y-6 p-6">
                        <section>
                            <h3 class="mb-2 text-sm font-semibold text-slate-800">Bobot &amp; Format Bukti</h3>
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                                <div class="flex items-baseline gap-2">
                                    <span class="text-2xl font-semibold text-maroon">{{ $ind->bobot }}</span>
                                    <span class="text-sm text-slate-600">× 3 bintang = maks {{ $ind->bobot * 3 }} poin</span>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-slate-200">
                                    Format: {{ $ind->eviden_format }}
                                </span>
                            </div>
                        </section>

                        <section>
                            <h3 class="mb-3 text-sm font-semibold text-slate-800">Rubrik Penilaian Bintang (Tahun {{ $tahun }})</h3>
                            <ul class="space-y-2.5">
                                @forelse ($ind->tiers->sortByDesc('bintang') as $tier)
                                    @php $terbaik = $tier->bintang === 3; @endphp
                                    <li class="flex items-start justify-between gap-3 rounded-lg border p-3.5 {{ $terbaik ? 'border-emerald-200 bg-emerald-50/70' : 'border-slate-200 bg-white' }}">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span class="shrink-0 font-bold {{ $terbaik ? 'text-emerald-600' : 'text-amber-500' }}" aria-label="{{ $tier->bintang }} bintang">
                                                {{ str_repeat('★', (int) $tier->bintang) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium {{ $terbaik ? 'text-emerald-950' : 'text-slate-800' }}">{{ $tier->label }}</p>
                                                @if ($tier->deskripsi_bukti)
                                                    <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $tier->deskripsi_bukti }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            data-edit-tier="{{ $tier->id }}"
                                            class="shrink-0 cursor-pointer rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:border-maroon hover:text-maroon"
                                        >
                                            Edit Rubrik
                                        </button>
                                    </li>
                                @empty
                                    <li class="rounded-lg border border-dashed border-slate-200 p-4 text-sm text-slate-500">
                                        Belum ada rubrik bintang untuk tahun {{ $tahun }}.
                                    </li>
                                @endforelse
                            </ul>
                        </section>
                    </div>
                </section>
            @endforeach
        </div>
    </div>

    {{-- Manajemen Ambang Predikat IID --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Ambang Predikat IID Tahun {{ $tahun }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">Rentang skor tidak boleh saling tumpang tindih agar penetapan predikat selalu deterministik.</p>
            </div>
            <button type="button" data-dialog-open="predikatAddModal" class="cursor-pointer rounded-lg bg-maroon px-3.5 py-2 text-xs font-semibold text-white hover:bg-maroon-hover">
                + Tambah Ambang Predikat
            </button>
        </div>

        <div class="mt-4 overflow-x-auto" tabindex="0" role="region" aria-label="Tabel ambang predikat">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="py-2.5 pr-4">Predikat</th>
                        <th scope="col" class="px-4 py-2.5">Skor Minimum</th>
                        <th scope="col" class="px-4 py-2.5">Skor Maksimum</th>
                        <th scope="col" class="py-2.5 pl-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($predikats as $p)
                        <tr>
                            <td class="py-3 pr-4 font-medium text-slate-800">{{ $p->nama_predikat }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ number_format((float) $p->skor_min, 2) }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ number_format((float) $p->skor_max, 2) }}</td>
                            <td class="py-3 pl-4 text-right">
                                <div class="inline-flex items-center gap-3">
                                    <button type="button" data-edit-predikat="{{ $p->id }}" class="cursor-pointer text-xs font-medium text-slate-600 hover:text-maroon hover:underline">
                                        Edit
                                    </button>
                                    <button type="button" data-delete-predikat="{{ $p->id }}" class="cursor-pointer text-xs font-medium text-rose-700 hover:underline">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-sm text-slate-500">Belum ada ambang predikat untuk tahun {{ $tahun }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Dialog Edit Indikator --}}
<dialog id="indikatorEditModal" closedby="any" aria-labelledby="indEditTitle" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
    <div class="border-b border-slate-100 px-6 py-4">
        <h2 id="indEditTitle" class="text-lg font-bold text-slate-900">
            Edit Indikator <span id="indEditKode" class="font-mono text-sm text-maroon"></span>
        </h2>
        <p class="mt-1 text-xs text-slate-500">Perbarui nama, bobot, format bukti, atau status aktif indikator.</p>
    </div>
    <form id="indikatorEditForm" method="POST" action="" class="space-y-4 px-6 py-5">
        @csrf
        @method('PUT')
        <div>
            <label for="indEditNama" class="mb-1 block text-sm font-medium text-slate-700">Nama Indikator</label>
            <input type="text" name="nama" id="indEditNama" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
        </div>
        <div>
            <label for="indEditDeskripsi" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi Resmi</label>
            <textarea name="deskripsi" id="indEditDeskripsi" rows="3" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"></textarea>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="indEditBobot" class="mb-1 block text-sm font-medium text-slate-700">Bobot (1-10)</label>
                <input type="number" name="bobot" id="indEditBobot" min="1" max="10" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label for="indEditTipeBukti" class="mb-1 block text-sm font-medium text-slate-700">Format Bukti</label>
                <select name="tipe_bukti" id="indEditTipeBukti" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
                    <option value="pdf">PDF</option>
                    <option value="foto">Foto (JPG/PNG)</option>
                    <option value="pdf_atau_gambar">PDF / Gambar</option>
                    <option value="video">Video (MP4/MOV/WebM)</option>
                </select>
            </div>
        </div>
        <div class="flex flex-wrap gap-6 pt-1">
            <div class="flex items-center gap-2">
                <input type="hidden" name="wajib" value="0">
                <input type="checkbox" name="wajib" id="indEditWajib" value="1" class="h-4 w-4 rounded border-slate-300 accent-maroon">
                <label for="indEditWajib" class="cursor-pointer text-sm text-slate-700">Indikator Wajib</label>
            </div>
            <div class="flex items-center gap-2">
                <input type="hidden" name="dalam_scope" value="0">
                <input type="checkbox" name="dalam_scope" id="indEditScope" value="1" class="h-4 w-4 rounded border-slate-300 accent-maroon">
                <label for="indEditScope" class="cursor-pointer text-sm text-slate-700">Aktif dalam Cakupan</label>
            </div>
        </div>
        <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
            <button type="button" data-dialog-close="indikatorEditModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white hover:bg-maroon-hover">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

{{-- Dialog Edit Rubrik Bintang (Tier) --}}
<dialog id="tierEditModal" closedby="any" aria-labelledby="tierEditTitle" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
    <div class="border-b border-slate-100 px-6 py-4">
        <h2 id="tierEditTitle" class="text-lg font-bold text-slate-900">Edit Rubrik Bintang</h2>
        <p class="mt-1 text-xs text-slate-500">Rubrik ini langsung digunakan oleh AI Blind Review dan halaman Inovator.</p>
    </div>
    <form id="tierEditForm" method="POST" action="" class="space-y-4 px-6 py-5">
        @csrf
        @method('PUT')
        <div>
            <label for="tierEditLabel" class="mb-1 block text-sm font-medium text-slate-700">Label Kriteria</label>
            <input type="text" name="label" id="tierEditLabel" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
        </div>
        <div>
            <label for="tierEditDeskripsi" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi Bukti Dukung</label>
            <textarea name="deskripsi_bukti" id="tierEditDeskripsi" rows="4" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"></textarea>
        </div>
        <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
            <button type="button" data-dialog-close="tierEditModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white hover:bg-maroon-hover">Simpan Rubrik</button>
        </div>
    </form>
</dialog>

{{-- Dialog Tambah Ambang Predikat --}}
<dialog id="predikatAddModal" closedby="any" aria-labelledby="predikatAddTitle" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
    <div class="border-b border-slate-100 px-6 py-4">
        <h2 id="predikatAddTitle" class="text-lg font-bold text-slate-900">Tambah Ambang Predikat ({{ $tahun }})</h2>
    </div>
    <form method="POST" action="{{ route('admin.predikat.web.store') }}" class="space-y-4 px-6 py-5">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <div>
            <label for="predNama" class="mb-1 block text-sm font-medium text-slate-700">Nama Predikat</label>
            <input type="text" name="nama_predikat" id="predNama" required placeholder="Contoh: Sangat Inovatif" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="predMin" class="mb-1 block text-sm font-medium text-slate-700">Skor Min</label>
                <input type="number" step="0.01" min="0" max="999" name="skor_min" id="predMin" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label for="predMax" class="mb-1 block text-sm font-medium text-slate-700">Skor Max</label>
                <input type="number" step="0.01" min="0" max="999" name="skor_max" id="predMax" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
        </div>
        <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
            <button type="button" data-dialog-close="predikatAddModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white hover:bg-maroon-hover">Simpan</button>
        </div>
    </form>
</dialog>

{{-- Dialog Salin Rubrik ke Tahun Baru --}}
<dialog id="salinTahunModal" closedby="any" aria-labelledby="salinTahunTitle" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
    <div class="border-b border-slate-100 px-6 py-4">
        <h2 id="salinTahunTitle" class="text-lg font-bold text-slate-900">Salin Rubrik ke Tahun Penilaian Baru</h2>
        <p class="mt-1 text-xs text-slate-500">Menyalin seluruh tier bintang &amp; ambang predikat dari tahun sumber ke tahun tujuan.</p>
    </div>
    <form method="POST" action="{{ route('admin.indikator.salin-tahun') }}" class="space-y-4 px-6 py-5">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="tahunSumber" class="mb-1 block text-sm font-medium text-slate-700">Tahun Sumber</label>
                <input type="number" min="2020" max="2100" name="tahun_sumber" id="tahunSumber" value="{{ $tahun }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label for="tahunTujuan" class="mb-1 block text-sm font-medium text-slate-700">Tahun Tujuan</label>
                <input type="number" min="2020" max="2100" name="tahun_tujuan" id="tahunTujuan" value="{{ (int) $tahun + 1 }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
        </div>
        <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
            <button type="button" data-dialog-close="salinTahunModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white hover:bg-maroon-hover">Salin Rubrik</button>
        </div>
    </form>
</dialog>

{{-- Dialog Edit Ambang Predikat --}}
<dialog id="predikatEditModal" closedby="any" aria-labelledby="predikatEditTitle" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
    <div class="border-b border-slate-100 px-6 py-4">
        <h2 id="predikatEditTitle" class="text-lg font-bold text-slate-900">Edit Ambang Predikat ({{ $tahun }})</h2>
    </div>
    <form id="predikatEditForm" method="POST" action="" class="space-y-4 px-6 py-5">
        @csrf
        @method('PUT')
        <div>
            <label for="predEditNama" class="mb-1 block text-sm font-medium text-slate-700">Nama Predikat</label>
            <input type="text" name="nama_predikat" id="predEditNama" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="predEditMin" class="mb-1 block text-sm font-medium text-slate-700">Skor Min</label>
                <input type="number" step="0.01" min="0" max="999" name="skor_min" id="predEditMin" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label for="predEditMax" class="mb-1 block text-sm font-medium text-slate-700">Skor Max</label>
                <input type="number" step="0.01" min="0" max="999" name="skor_max" id="predEditMax" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
        </div>
        <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
            <button type="button" data-dialog-close="predikatEditModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white hover:bg-maroon-hover">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

{{-- Dialog Hapus Ambang Predikat --}}
<dialog id="predikatDeleteModal" closedby="any" aria-labelledby="predikatDeleteTitle" class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
    <h2 id="predikatDeleteTitle" class="mb-2 text-lg font-bold text-slate-900">Hapus Ambang Predikat?</h2>
    <p id="predikatDeleteDesc" class="mb-6 text-sm text-slate-600">Ambang predikat ini akan dihapus dari tahun {{ $tahun }}.</p>
    <form id="predikatDeleteForm" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="flex items-center justify-end gap-3">
            <button type="button" data-dialog-close="predikatDeleteModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-rose-700 px-4 py-2 text-sm font-medium text-white hover:bg-rose-800">Ya, Hapus</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const indikatorMap = @js($indikatorPayloads);
    const tierMap = @js($tierPayloads);
    const predikatMap = @js($predikatPayloads);
    const modal = document.getElementById('indikatorEditModal');
    const form = document.getElementById('indikatorEditForm');
    const tierModal = document.getElementById('tierEditModal');
    const tierForm = document.getElementById('tierEditForm');
    const searchInput = document.getElementById('indikatorSearch');
    const list = document.getElementById('indikatorList');
    const empty = document.getElementById('emptyState');

    function selectIndikator(kode) {
        document.querySelectorAll('.indikator-item').forEach((btn) => {
            btn.classList.remove('border-maroon', 'bg-brand-50');
            btn.classList.add('border-transparent');
        });
        const activeBtn = document.querySelector(`[data-kode="${kode}"] .indikator-item`);
        if (activeBtn) {
            activeBtn.classList.remove('border-transparent');
            activeBtn.classList.add('border-maroon', 'bg-brand-50');
        }

        document.querySelectorAll('.indikator-detail').forEach((el) => el.classList.add('hidden'));
        const detail = document.getElementById('detail-' + kode);
        if (detail) {
            detail.classList.remove('hidden');
            if (window.innerWidth < 1024) detail.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    document.addEventListener('click', (e) => {
        const selectBtn = e.target.closest('[data-select-indikator]');
        if (selectBtn) {
            selectIndikator(selectBtn.getAttribute('data-select-indikator'));
            return;
        }
        const editBtn = e.target.closest('[data-edit-indikator]');
        if (editBtn) {
            const data = indikatorMap[editBtn.getAttribute('data-edit-indikator')];
            if (!data || !modal || !form) return;
            form.action = data.update_url;
            document.getElementById('indEditKode').textContent = '#' + data.kode;
            document.getElementById('indEditNama').value = data.nama || '';
            document.getElementById('indEditDeskripsi').value = data.deskripsi || '';
            document.getElementById('indEditBobot').value = data.bobot || 1;
            document.getElementById('indEditTipeBukti').value = data.tipe_bukti || 'pdf';
            document.getElementById('indEditWajib').checked = !!data.wajib;
            document.getElementById('indEditScope').checked = !!data.dalam_scope;
            modal.showModal();
            return;
        }
        const tierBtn = e.target.closest('[data-edit-tier]');
        if (tierBtn) {
            const t = tierMap[tierBtn.getAttribute('data-edit-tier')];
            if (!t || !tierModal || !tierForm) return;
            tierForm.action = t.update_url;
            document.getElementById('tierEditTitle').textContent = `Edit Rubrik Bintang ${t.bintang} (Indikator #${t.kode})`;
            document.getElementById('tierEditLabel').value = t.label || '';
            document.getElementById('tierEditDeskripsi').value = t.deskripsi_bukti || '';
            tierModal.showModal();
            return;
        }
        const editPredBtn = e.target.closest('[data-edit-predikat]');
        if (editPredBtn) {
            const p = predikatMap[editPredBtn.getAttribute('data-edit-predikat')];
            const pModal = document.getElementById('predikatEditModal');
            const pForm = document.getElementById('predikatEditForm');
            if (!p || !pModal || !pForm) return;
            pForm.action = p.update_url;
            document.getElementById('predEditNama').value = p.nama_predikat || '';
            document.getElementById('predEditMin').value = p.skor_min ?? 0;
            document.getElementById('predEditMax').value = p.skor_max ?? 0;
            pModal.showModal();
            return;
        }
        const delPredBtn = e.target.closest('[data-delete-predikat]');
        if (delPredBtn) {
            const p = predikatMap[delPredBtn.getAttribute('data-delete-predikat')];
            const dModal = document.getElementById('predikatDeleteModal');
            const dForm = document.getElementById('predikatDeleteForm');
            if (!p || !dModal || !dForm) return;
            dForm.action = p.delete_url;
            document.getElementById('predikatDeleteDesc').textContent = `Hapus ambang predikat "${p.nama_predikat}" dari tahun {{ $tahun }}?`;
            dModal.showModal();
        }
    });

    searchInput?.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        let visible = 0;
        list?.querySelectorAll('li').forEach((li) => {
            const match = !q || (li.dataset.search || '').includes(q);
            li.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        empty?.classList.toggle('hidden', visible > 0);
        list?.classList.toggle('hidden', visible === 0);
    });
})();
</script>
@endsection
