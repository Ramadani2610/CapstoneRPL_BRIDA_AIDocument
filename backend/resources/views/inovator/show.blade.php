@extends('layouts.app')

@section('title', $submission->judul . ' - SIGAP Inovasi')

@section('content')
    @php
        $bisaDiubah = $submission->bolehDiubah();
        $kurangSubmit = $kurangSubmit ?? [];
        $keputusan = $keputusan ?? collect();
        $jumlahKata = (int) ($jumlahKataRancangBangun ?? 0);
        $statusClass = match ($submission->status) {
            \App\Models\Submission::STATUS_DITERIMA => 'bg-emerald-50 text-emerald-700',
            \App\Models\Submission::STATUS_DITOLAK => 'bg-rose-50 text-rose-700',
            \App\Models\Submission::STATUS_DIREVISI => 'bg-amber-50 text-amber-800',
            \App\Models\Submission::STATUS_DIAJUKAN, \App\Models\Submission::STATUS_DIPROSES => 'bg-blue-50 text-blue-700',
            default => 'bg-slate-100 text-slate-700',
        };
    @endphp

    <div class="mb-6">
        <a href="{{ route('inovator.dashboard') }}" class="text-sm text-slate-500 hover:text-maroon hover:underline">&larr; Kembali ke Dashboard</a>

        <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-bold text-slate-900">{{ $submission->judul }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    <span class="font-mono">{{ $submission->kode }}</span> &middot; {{ $submission->opd }} &middot; {{ $submission->tahun }}
                    @if ($submission->kategori)
                        &middot; {{ $submission->kategori }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ ucfirst($submission->status) }}
                </span>

                @if ($bisaDiubah)
                    <button
                        type="button"
                        data-dialog-open="editInfoModal"
                        class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Edit Info Dasar
                    </button>

                    <form method="POST" action="{{ route('inovator.submit', $submission) }}" onsubmit="return confirm('Kirim pengajuan ini ke verifikator BRIDA? Setelah dikirim, data tidak bisa diubah kecuali diminta revisi.');">
                        @csrf
                        <button type="submit"
                                class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-semibold text-white transition hover:bg-maroon-hover">
                            Kirim Pengajuan
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Ringkasan Hasil Penilaian Verifikator (bila sudah ada keputusan / ditolak) --}}
    @if ($submission->total_skor !== null || in_array($submission->status, [\App\Models\Submission::STATUS_DITERIMA, \App\Models\Submission::STATUS_DITOLAK], true))
        <section class="mb-6 rounded-xl border {{ $submission->status === \App\Models\Submission::STATUS_DITOLAK ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50' }} px-5 py-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $submission->status === \App\Models\Submission::STATUS_DITOLAK ? 'text-rose-700' : 'text-emerald-700' }}">
                        {{ $submission->status === \App\Models\Submission::STATUS_DITOLAK ? 'Pengajuan Ditolak Verifikator' : 'Hasil Penilaian Verifikator BRIDA' }}
                    </p>
                    @if ($submission->total_skor !== null)
                        <p class="mt-1 text-xl font-bold text-slate-900">
                            Skor Total: {{ number_format((float) $submission->total_skor, 2, ',', '.') }} poin
                            @if ($submission->predikat)
                                <span class="ml-2 inline-flex rounded-full bg-white px-3 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                                    {{ $submission->predikat }}
                                </span>
                            @endif
                        </p>
                    @endif
                </div>
                @if ($submission->decided_at)
                    <span class="text-xs text-slate-600">Ditetapkan {{ $submission->decided_at->translatedFormat('d M Y, H:i') }}</span>
                @endif
            </div>
        </section>
    @endif

    {{-- Catatan revisi atau alasan penolakan --}}
    @if ($submission->catatan_revisi)
        <div class="mb-6 rounded-xl border {{ $submission->status === \App\Models\Submission::STATUS_DITOLAK ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-800' }} px-4 py-3 text-sm">
            <p class="font-semibold">{{ $submission->status === \App\Models\Submission::STATUS_DITOLAK ? 'Alasan penolakan dari verifikator' : 'Catatan revisi dari verifikator' }}</p>
            <p class="mt-1 whitespace-pre-line">{{ $submission->catatan_revisi }}</p>
        </div>
    @endif

    {{-- Checklist Kelengkapan Sebelum Kirim --}}
    @if ($bisaDiubah)
        <section class="mb-6 rounded-xl border {{ count($kurangSubmit) > 0 ? 'border-amber-200 bg-amber-50/60' : 'border-emerald-200 bg-emerald-50/60' }} px-5 py-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold {{ count($kurangSubmit) > 0 ? 'text-amber-900' : 'text-emerald-900' }}">
                    {{ count($kurangSubmit) > 0 ? 'Kelengkapan yang perlu dipenuhi sebelum mengirim (' . count($kurangSubmit) . '):' : 'Seluruh syarat wajib dan bukti pendukung siap dikirim!' }}
                </p>
                <span class="text-xs {{ $jumlahKata >= 300 ? 'text-emerald-700' : 'text-amber-800' }}">
                    Rancang Bangun: {{ $jumlahKata }} / 300 kata (anjuran IID)
                </span>
            </div>
            @if (count($kurangSubmit) > 0)
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-amber-900">
                    @foreach ($kurangSubmit as $itemKurang)
                        <li>
                            @if (!empty($itemKurang['kode']))
                                <a href="#indikator-{{ $itemKurang['kode'] }}" class="underline hover:text-maroon">{{ $itemKurang['pesan'] }}</a>
                            @else
                                {{ $itemKurang['pesan'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    {{-- Daftar Indikator --}}
    <div class="space-y-4">
        @foreach ($indikators as $indikator)
            @php
                $param = $dipilih->get($indikator->id);
                $berkas = $evidences->get($indikator->id, collect());
                $hasilVerif = $keputusan->get($indikator->id);
            @endphp

            <article id="indikator-{{ $indikator->kode }}" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 px-4 py-3.5">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-slate-900">
                            #{{ $indikator->kode }} {{ $indikator->nama }}
                            @if ($indikator->wajib)
                                <span class="ml-1 rounded bg-rose-50 px-1.5 py-0.5 text-xs font-semibold text-rose-700">Wajib</span>
                            @endif
                        </p>
                        @if ($indikator->deskripsi)
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $indikator->deskripsi }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">
                            Bobot {{ $indikator->bobot }} &middot; Bukti {{ strtoupper(str_replace('_', ' / ', $indikator->tipe_bukti)) }}
                            @if ($indikator->rentang_tahun === 't0_t1_t2')
                                &middot; Rentang T-0 / T-1 / T-2
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-3 py-1 text-xs font-medium {{ $param ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $param ? 'Klaim: ' . str_repeat('★', (int) $param->bintang_diklaim) : 'Belum dipilih' }}
                        </span>
                        @if ($hasilVerif)
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-maroon">
                                Final: {{ str_repeat('★', (int) $hasilVerif->bintang_final) }} ({{ number_format((float) $hasilVerif->skor, 0) }} poin)
                            </span>
                        @endif
                    </div>
                </div>

                @if ($hasilVerif && filled($hasilVerif->catatan))
                    <div class="border-b border-slate-100 bg-brand-50/40 px-4 py-2.5 text-xs text-slate-700">
                        <strong class="text-maroon">Catatan Verifikator:</strong> {{ $hasilVerif->catatan }}
                    </div>
                @endif

                <div class="grid gap-4 px-4 py-4 lg:grid-cols-2">
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Pilih Tingkat (Rubrik IID {{ $submission->tahun }})</p>

                        @if ($bisaDiubah)
                            <form method="POST" action="{{ route('inovator.parameter.simpan', $submission) }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="indicator_id" value="{{ $indikator->id }}">

                                @forelse ($indikator->tiers as $tier)
                                    <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                        <input type="radio" name="tier_id" value="{{ $tier->id }}"
                                               @checked($param && $param->tier_id === $tier->id)
                                               class="mt-0.5 accent-maroon">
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
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit" class="cursor-pointer rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                            Simpan Tingkat
                                        </button>
                                        @if ($param && ! $indikator->wajib)
                                            <button
                                                type="submit"
                                                form="hapus-param-{{ $indikator->kode }}"
                                                class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50 hover:underline"
                                            >
                                                Batalkan Pilihan
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </form>
                            @if ($param && ! $indikator->wajib)
                                <form id="hapus-param-{{ $indikator->kode }}" method="POST" action="{{ route('inovator.parameter.hapus', [$submission, $indikator]) }}" class="hidden">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endif
                        @else
                            <p class="text-sm text-slate-600">
                                {{ $param ? 'Diklaim bintang ' . $param->bintang_diklaim . ($param->tier ? ' (' . $param->tier->label . ')' : '') : 'Tidak dipilih' }}
                            </p>
                        @endif
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Berkas Bukti ({{ $berkas->count() }})</p>

                        <ul class="mb-3 space-y-1.5">
                            @forelse ($berkas as $e)
                                <li class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                    <div class="min-w-0">
                                        <a href="{{ route('inovator.evidence.file', $e) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="block truncate font-medium text-maroon hover:underline"
                                           title="Lihat berkas {{ $e->nama_asli }}">
                                            {{ $e->nama_asli }}
                                        </a>
                                        @if ($e->tahun_dokumen)
                                            <span class="text-xs text-slate-400">Tahun {{ $e->tahun_dokumen }}</span>
                                        @endif
                                    </div>

                                    @if ($bisaDiubah)
                                        <form method="POST" action="{{ route('inovator.evidence.hapus', $e) }}" onsubmit="return confirm('Hapus berkas bukti ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cursor-pointer text-xs font-medium text-rose-700 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </li>
                            @empty
                                <li class="text-sm text-slate-500">Belum ada berkas.</li>
                            @endforelse
                        </ul>

                        @if ($bisaDiubah)
                            @php($acceptAttr = \App\Services\EvidenceUploadService::acceptHtmlUntuk((string) $indikator->tipe_bukti))
                            <form method="POST" action="{{ route('inovator.evidence.upload', $submission) }}"
                                  enctype="multipart/form-data" class="space-y-2">
                                @csrf
                                <input type="hidden" name="indicator_id" value="{{ $indikator->id }}">

                                <label for="file_indikator_{{ $indikator->id }}" class="sr-only">Pilih berkas bukti</label>
                                <input type="file"
                                       id="file_indikator_{{ $indikator->id }}"
                                       name="file"
                                       @if ($acceptAttr !== '') accept="{{ $acceptAttr }}" @endif
                                       required
                                       class="block w-full text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium">

                                <div class="flex items-center gap-2">
                                    <label for="tahun_dokumen_{{ $indikator->id }}" class="sr-only">Tahun dokumen</label>
                                    <input type="number"
                                           id="tahun_dokumen_{{ $indikator->id }}"
                                           name="tahun_dokumen"
                                           min="2000"
                                           max="2100"
                                           placeholder="Tahun dokumen"
                                           class="w-36 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">

                                    <button type="submit" class="cursor-pointer rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                        Unggah
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Dialog Edit Info Dasar Pengajuan --}}
    @if ($bisaDiubah)
        <dialog id="editInfoModal" closedby="any" aria-labelledby="editInfoTitle" class="m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 id="editInfoTitle" class="text-lg font-bold text-slate-900">Edit Info Dasar &amp; Rancang Bangun</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Perbarui judul, OPD, kategori, atau uraian rancang bangun inovasi.</p>
                </div>
                <button type="button" data-dialog-close="editInfoModal" class="cursor-pointer rounded-lg px-2 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">✕</button>
            </div>

            <form method="POST" action="{{ route('inovator.update', $submission) }}" class="space-y-4 px-6 py-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="edit_judul" class="mb-1 block text-sm font-medium text-slate-700">Judul Inovasi <span class="text-rose-600">*</span></label>
                    <input id="edit_judul" name="judul" type="text" required minlength="3" value="{{ old('judul', $submission->judul) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_opd" class="mb-1 block text-sm font-medium text-slate-700">OPD / Unit Kerja <span class="text-rose-600">*</span></label>
                        <input id="edit_opd" name="opd" type="text" required value="{{ old('opd', $submission->opd) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
                    </div>
                    <div>
                        <label for="edit_kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                        <select id="edit_kategori" name="kategori" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
                            <option value="">Pilih kategori</option>
                            @foreach (['Tata Kelola Pemerintahan', 'Pelayanan Publik', 'Bentuk Inovasi Daerah Lainnya'] as $kat)
                                <option value="{{ $kat }}" @selected(old('kategori', $submission->kategori) === $kat)>{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit_deskripsi" class="mb-1 block text-sm font-medium text-slate-700">Rancang Bangun &amp; Pokok Perubahan</label>
                    <textarea id="edit_deskripsi" name="deskripsi" rows="6" maxlength="10000" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm leading-relaxed focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">{{ old('deskripsi', $submission->deskripsi) }}</textarea>
                </div>

                <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button" data-dialog-close="editInfoModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
                    <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-hover">Simpan Perubahan</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
