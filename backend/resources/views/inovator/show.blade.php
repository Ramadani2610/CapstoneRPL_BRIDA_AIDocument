@extends('layouts.inovator')

@section('title', $submission->judul . ' - SIGAP Inovasi')

@section('content')

    @php($bisaDiubah = $submission->bolehDiubah())

    <div class="mb-6">
        <a href="{{ route('inovator.index') }}" class="text-sm text-slate-500 hover:underline">&larr; Kembali</a>

        <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $submission->judul }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $submission->kode }} &middot; {{ $submission->opd }} &middot; {{ $submission->tahun }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-medium text-slate-700">
                    {{ ucfirst($submission->status) }}
                </span>

                @if ($bisaDiubah)
                    <form method="POST" action="{{ route('inovator.submit', $submission) }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg bg-red-800 px-4 py-2 text-sm font-semibold text-white hover:bg-red-900">
                            Kirim Pengajuan
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if ($submission->catatan_revisi)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <p class="font-semibold">Catatan revisi dari verifikator</p>
            <p class="mt-1 whitespace-pre-line">{{ $submission->catatan_revisi }}</p>
        </div>
    @endif

    <div class="space-y-4">
        @foreach ($indikators as $indikator)
            @php($param = $dipilih->get($indikator->id))
            @php($berkas = $evidences->get($indikator->id, collect()))

            <div class="rounded-xl border border-slate-200 bg-white">

                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                    <div>
                        <p class="font-medium text-slate-900">
                            #{{ $indikator->kode }} {{ $indikator->nama }}
                            @if ($indikator->wajib)
                                <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-xs font-semibold text-red-700">Wajib</span>
                            @endif
                        </p>
                        <p class="text-xs text-slate-500">Bobot {{ $indikator->bobot }} &middot; Bukti {{ strtoupper(str_replace('_', ' / ', $indikator->tipe_bukti)) }}</p>
                    </div>

                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $param ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $param ? 'Bintang ' . $param->bintang_diklaim : 'Belum dipilih' }}
                    </span>
                </div>

                <div class="grid gap-4 px-4 py-4 lg:grid-cols-2">

                    <div>
                        <p class="mb-2 text-xs uppercase tracking-wide text-slate-500">Pilih Tingkat</p>

                        @if ($bisaDiubah)
                            <form method="POST" action="{{ route('inovator.parameter.simpan', $submission) }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="indicator_id" value="{{ $indikator->id }}">

                                @forelse ($indikator->tiers as $tier)
                                    <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                        <input type="radio" name="tier_id" value="{{ $tier->id }}"
                                               @checked($param && $param->tier_id === $tier->id)
                                               class="mt-0.5">
                                        <span>
                                            <span class="font-medium text-slate-800">Bintang {{ $tier->bintang }} - {{ $tier->label }}</span>
                                            @if ($tier->deskripsi_bukti)
                                                <span class="block text-xs text-slate-500">{{ $tier->deskripsi_bukti }}</span>
                                            @endif
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-slate-500">Belum ada tingkat untuk tahun {{ $submission->tahun }}.</p>
                                @endforelse

                                @if ($indikator->tiers->isNotEmpty())
                                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-100">
                                        Simpan Tingkat
                                    </button>
                                @endif
                            </form>
                        @else
                            <p class="text-sm text-slate-600">
                                {{ $param ? 'Diklaim bintang ' . $param->bintang_diklaim : 'Tidak dipilih' }}
                            </p>
                        @endif
                    </div>

                    <div>
                        <p class="mb-2 text-xs uppercase tracking-wide text-slate-500">Berkas Bukti</p>

                        <ul class="mb-3 space-y-1">
                            @forelse ($berkas as $e)
                                <li class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                    <span class="truncate text-slate-700">{{ $e->nama_asli }}</span>

                                    @if ($bisaDiubah)
                                        <form method="POST" action="{{ route('inovator.evidence.hapus', $e) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-red-700 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </li>
                            @empty
                                <li class="text-sm text-slate-500">Belum ada berkas.</li>
                            @endforelse
                        </ul>

                        @if ($bisaDiubah)
                            <form method="POST" action="{{ route('inovator.evidence.upload', $submission) }}"
                                  enctype="multipart/form-data" class="space-y-2">
                                @csrf
                                <input type="hidden" name="indicator_id" value="{{ $indikator->id }}">

                                <input type="file" name="file" required
                                       class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium">

                                <div class="flex items-center gap-2">
                                    <input type="number" name="tahun_dokumen" min="2000" max="2100"
                                           placeholder="Tahun dokumen"
                                           class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">

                                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-100">
                                        Unggah
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>

                </div>
            </div>
        @endforeach
    </div>

@endsection
