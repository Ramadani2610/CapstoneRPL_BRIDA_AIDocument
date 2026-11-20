@extends('layouts.inovator')

@section('title', 'Buat Pengajuan - SIGAP Inovasi')

@section('content')

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Buat Pengajuan Baru</h1>
        <p class="mt-1 text-sm text-slate-500">Data dasar dulu; parameter indikator dan bukti diisi setelah draft tersimpan.</p>
    </div>

    <form method="POST" action="{{ route('inovator.store') }}" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf

        <div>
            <label for="judul" class="mb-1 block text-sm font-medium text-slate-700">Judul Inovasi</label>
            <input id="judul" name="judul" type="text" value="{{ old('judul') }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-700 focus:outline-none focus:ring-1 focus:ring-red-700">
        </div>

        <div>
            <label for="opd" class="mb-1 block text-sm font-medium text-slate-700">OPD Pengusul</label>
            <input id="opd" name="opd" type="text" value="{{ old('opd', auth()->user()->instansi) }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-700 focus:outline-none focus:ring-1 focus:ring-red-700">
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                <input id="kategori" name="kategori" type="text" value="{{ old('kategori') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-700 focus:outline-none focus:ring-1 focus:ring-red-700">
            </div>

            <div>
                <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun</label>
                <input id="tahun" name="tahun" type="number" min="2020" max="2100" value="{{ old('tahun', now()->year) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-700 focus:outline-none focus:ring-1 focus:ring-red-700">
            </div>
        </div>

        <div>
            <label for="deskripsi" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="4"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-700 focus:outline-none focus:ring-1 focus:ring-red-700">{{ old('deskripsi') }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-red-800 px-4 py-2 text-sm font-semibold text-white hover:bg-red-900">
                Simpan Draft
            </button>
            <a href="{{ route('inovator.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>

@endsection
