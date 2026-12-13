@extends('layouts.app')

@section('title', 'Detail Review Pengajuan - SIGAP Inovasi')

@section('content')
@php
    $bisaTindak = (bool) ($bisaTindak ?? in_array($review['status'], ['diajukan', 'diproses'], true));
    $bisaUbah = (bool) ($bisaUbah ?? $bisaTindak);
    $aiJalan = (bool) ($aiJalan ?? false);
    $jumlahDiklaim = count(array_filter($review['per_indikator'], fn ($i) => $i['sudah_diklaim'] ?? true));
    $jumlahBelumDiklaim = count($review['per_indikator']) - $jumlahDiklaim;
    $gateFindings = $review['gate_findings'] ?? [];
    $gateSummary = $review['gate_summary'] ?? null;

    $statusLabel = [
        'diajukan' => 'Menunggu Review',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
        'direvisi' => 'Perlu Revisi',
        'draft' => 'Draft',
        'diproses' => 'Sedang Diproses',
    ][$review['status'] ?? ''] ?? ucfirst(str_replace('_', ' ', $review['status'] ?? 'Belum diketahui'));

    $statusClass = match ($review['status'] ?? '') {
        'diterima' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'ditolak' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'direvisi' => 'bg-orange-50 text-orange-800 ring-orange-200',
        'diajukan' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'diproses' => 'bg-blue-50 text-blue-700 ring-blue-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };

    $formatStars = fn ($n) => $n ? str_repeat('★', (int) $n) : '—';

    $oldKeputusanByKode = collect(old('keputusan', []))
        ->filter(fn ($row) => is_array($row) && isset($row['indicator_kode']))
        ->keyBy(fn ($row) => (int) $row['indicator_kode']);
@endphp

<div class="space-y-6" id="reviewPage">
    {{-- Breadcrumb --}}
    <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('verifikator.dashboard') }}" class="inline-flex items-center gap-1.5 font-medium text-maroon hover:underline">
            <span aria-hidden="true">←</span> Kembali ke Dashboard
        </a>
        <span>/</span>
        <span>Detail Review</span>
        <span>/</span>
        <span class="font-medium text-slate-700" aria-current="page">{{ $review['kode'] }}</span>
    </nav>

    {{-- Header pengajuan --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-brand-700 to-brand-500 px-6 py-6 text-white sm:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-100">Detail Pengajuan · {{ $review['kode'] }} · Tahun {{ $review['tahun'] }}</p>
                    <h1 class="mt-2 break-words text-2xl font-bold leading-tight sm:text-3xl">{{ $review['judul'] }}</h1>
                    <p class="mt-3 max-w-2xl whitespace-pre-line text-sm leading-relaxed text-brand-50">{{ $review['deskripsi'] ?: 'Tidak ada deskripsi pengajuan.' }}</p>
                </div>
                <span class="inline-flex shrink-0 items-center rounded-full px-4 py-2 text-xs font-semibold ring-1 {{ $statusClass }}">
                    {{ $statusLabel }}
                </span>
            </div>
        </div>
        <div class="grid grid-cols-1 gap-4 px-5 py-5 sm:grid-cols-2 sm:px-8 lg:grid-cols-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Perangkat Daerah</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $review['opd'] }}</p>
            </div>
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Diajukan oleh</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $review['diajukan_oleh'] }}</p>
            </div>
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Kategori</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $review['kategori'] ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Tanggal Pengajuan</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $review['submitted_at'] ?: '—' }}</p>
            </div>
        </div>
    </section>

    {{-- Catatan Penolakan / Revisi Aktif --}}
    @if (!empty($review['catatan_revisi']) && in_array($review['status'], ['direvisi', 'ditolak'], true))
        <section class="rounded-xl border {{ $review['status'] === 'ditolak' ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-amber-200 bg-amber-50 text-amber-900' }} p-4">
            <p class="text-sm font-semibold">{{ $review['status'] === 'ditolak' ? 'Alasan Penolakan Pengajuan' : 'Catatan Permintaan Revisi' }}</p>
            <p class="mt-1 whitespace-pre-line text-sm">{{ $review['catatan_revisi'] }}</p>
        </section>
    @endif

    {{-- Banner Gate Fisik IID (Level Pengajuan — terpisah dari kartu Indikator #21) --}}
    @if ($gateSummary)
        @php
            $adaKritis = collect($gateFindings)->contains(fn ($f) => ($f['tingkat'] ?? 'kritis') === 'kritis');
        @endphp
        <section class="rounded-xl border {{ $adaKritis ? 'border-rose-200 bg-rose-50/70' : (count($gateFindings) > 0 ? 'border-amber-200 bg-amber-50/70' : 'border-emerald-200 bg-emerald-50/70') }} p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-semibold {{ $adaKritis ? 'text-rose-900' : (count($gateFindings) > 0 ? 'text-amber-900' : 'text-emerald-900') }}">
                    Pemeriksaan Gate Fisik IID {{ $review['tahun'] }}
                </p>
                <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                    {{ count($gateFindings) === 0 ? 'Lolos' : count($gateFindings).' temuan' }}
                </span>
            </div>
            @if (count($gateFindings) === 0)
                <p class="mt-1 text-xs text-emerald-800">{{ $gateSummary }}</p>
            @else
                <ul class="mt-2 space-y-1 text-xs {{ $adaKritis ? 'text-rose-800' : 'text-amber-800' }}">
                    @foreach ($gateFindings as $temuan)
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 inline-block rounded px-1.5 py-0.5 text-[10px] font-bold uppercase {{ ($temuan['tingkat'] ?? 'kritis') === 'kritis' ? 'bg-rose-200 text-rose-900' : 'bg-amber-200 text-amber-900' }}">
                                {{ ($temuan['tingkat'] ?? 'kritis') === 'kritis' ? 'Kritis' : 'Info' }}
                            </span>
                            <span>{{ $temuan['pesan'] ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    {{-- Informasi & Aksi AI + Revisi/Tolak --}}
    <section class="rounded-xl border border-blue-200 bg-blue-50/70 p-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-700">i</div>
                <div>
                    <p class="text-sm font-semibold text-blue-900">AI hanya memberikan rekomendasi (Blind Review Rubrik IID {{ $review['tahun'] }})</p>
                    <p class="mt-0.5 text-sm leading-relaxed text-blue-800">AI menilai teks dokumen secara objektif tanpa melihat klaim bintang inovator. Nilai final tetap di tangan Verifikator.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btnTentangAI" class="cursor-pointer rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100">
                    Tentang Analisis AI
                </button>
                @if ($bisaTindak)
                    <form method="POST" action="{{ route('verifikator.review.run-ai', ['submission' => $review['id']]) }}">
                        @csrf
                        <button type="submit" id="btnJalankanAI" class="cursor-pointer rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100">
                            ↻ Jalankan Analisis AI
                        </button>
                    </form>
                    <button type="button" id="btnMintaRevisi" class="cursor-pointer rounded-lg border border-maroon bg-white px-3 py-2 text-sm font-semibold text-maroon hover:bg-brand-50">
                        Minta Revisi
                    </button>
                    <button type="button" id="btnTolakPengajuan" class="cursor-pointer rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                        Tolak Pengajuan
                    </button>
                @endif
            </div>
        </div>
        <div id="infoAI" hidden class="mt-4 rounded-lg border border-blue-200 bg-white p-3 text-sm text-slate-600">
            Rekomendasi AI disusun menggunakan rubrik bintang resmi Indeks Inovasi Daerah (IID) Kemendagri dari database (3★/2★/1★) secara blind-review tanpa mengetahui klaim inovator. Verifikator tetap wajib memeriksa keaslian dokumen, tanda tangan pejabat berwenang, dan relevansi substansi.
        </div>
    </section>

    {{-- Ringkasan skor --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-live="polite">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Skor Sementara</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">
                    <span id="totalScore">0</span>
                    <span class="text-base font-medium text-slate-400">/ <span id="maxScore">0</span> poin</span>
                    @if (!empty($review['predikat']))
                        <span class="ml-2 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                            Predikat: {{ $review['predikat'] }}
                        </span>
                    @endif
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    <span id="ratedCount">0</span> dari {{ $jumlahDiklaim }} indikator diklaim sudah dinilai.
                </p>
                <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-medium">
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600 ring-1 ring-slate-200">{{ count($review['per_indikator']) }} indikator dalam scope</span>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700 ring-1 ring-emerald-200">{{ $jumlahDiklaim }} diklaim</span>
                    @if ($jumlahBelumDiklaim > 0)
                        <span class="rounded-full bg-slate-50 px-2.5 py-1 text-slate-500 ring-1 ring-slate-200">{{ $jumlahBelumDiklaim }} belum diklaim</span>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('verifikator.dashboard') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Kembali ke Dashboard</a>
                @if ($bisaUbah)
                    <button type="button" id="btnSimpanKeputusan" class="cursor-pointer rounded-lg bg-maroon px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-maroon-hover">
                        Simpan Keputusan
                    </button>
                @endif
            </div>
        </div>
        <div class="mt-3 border-t border-slate-100 pt-3">
            <p class="text-xs leading-relaxed text-slate-400">Skor di atas merupakan pratinjau berdasarkan bobot dan bintang final. Penetapan skor total dan predikat resmi IID (Sangat Inovatif ≥ 65,01 · Inovatif 40,01–65,00 · Kurang Inovatif 0,01–40,00) dihitung oleh backend.</p>
        </div>
    </section>

    {{-- Penilaian per indikator --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Penilaian per Indikator</h2>
            <p class="mt-1 text-sm text-slate-500">Bandingkan klaim inovator, rubrik IID {{ $review['tahun'] }}, bukti dokumen, dan usulan AI sebelum menentukan nilai final.</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-500">
            Skala penilaian: <strong class="text-slate-700">1–3 bintang</strong>
        </div>
    </div>

    <div class="space-y-4">
        @forelse ($review['per_indikator'] as $item)
            @php
                $usulanList = collect($item['usulan_ai'] ?? []);
                $aiLlm = $usulanList->firstWhere('mesin', 'llm');
                $aiInfo = $aiLlm ?? $usulanList->first(fn ($a) => in_array($a['mesin'] ?? '', ['ocr', 'placeholder'], true));
                $confidence = isset($aiLlm['keyakinan']) ? (float) $aiLlm['keyakinan'] : null;
                $confidenceLow = $confidence !== null && $confidence > 0 && $confidence < 0.5;
                $confidenceClass = !$aiLlm
                    ? 'bg-slate-100 text-slate-600 ring-slate-200'
                    : (($aiLlm['usulan_bintang'] ?? null) === null
                        ? 'bg-rose-50 text-rose-700 ring-rose-200'
                        : ($confidenceLow ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-emerald-50 text-emerald-700 ring-emerald-200'));
                $oldRow = $oldKeputusanByKode->get((int) $item['indicator_kode']);
                $initialValue = $oldRow['bintang_final'] ?? ($item['keputusan']['bintang_final'] ?? null);
                $initialCatatan = $oldRow['catatan'] ?? ($item['keputusan']['catatan'] ?? '');
                $gateIndikator = $item['gate_findings'] ?? [];
            @endphp

            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-slate-400">INDIKATOR {{ str_pad($item['indicator_kode'], 2, '0', STR_PAD_LEFT) }}</span>
                            @if ($item['wajib'])
                                <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 ring-1 ring-rose-100">Wajib</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">Opsional</span>
                            @endif
                            @if (!($item['sudah_diklaim'] ?? true))
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500 ring-1 ring-slate-200">Belum diklaim</span>
                            @endif
                        </div>
                        <h3 class="mt-1 text-base font-bold text-slate-900">{{ $item['indicator_nama'] }}</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Bobot <strong class="text-slate-700">{{ $item['bobot'] }}</strong>
                            <span class="mx-1 text-slate-300">·</span>
                            Klaim inovator:
                            @if ($item['sudah_diklaim'] ?? true)
                                <strong class="text-amber-600">{{ $formatStars($item['bintang_diklaim'] ?? null) }}</strong>
                                @if (!empty($item['tier_label']))
                                    <span class="text-slate-500">({{ $item['tier_label'] }})</span>
                                @endif
                            @else
                                <span class="text-slate-400">— belum diklaim</span>
                            @endif
                        </p>

                        @if (!empty($item['tiers']))
                            <details class="mt-2">
                                <summary class="cursor-pointer text-xs font-medium text-maroon hover:underline">Lihat rubrik resmi IID {{ $review['tahun'] }}</summary>
                                <ul class="mt-2 space-y-1 rounded-lg border border-slate-100 bg-slate-50 p-3 text-xs text-slate-600">
                                    @foreach ($item['tiers'] as $tier)
                                        <li><strong class="text-slate-800">{{ str_repeat('★', (int) $tier['bintang']) }}</strong> {{ $tier['label'] }}@if (!empty($tier['deskripsi_bukti'])) — <span class="text-slate-500">{{ $tier['deskripsi_bukti'] }}</span>@endif</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>

                    @if ($item['sudah_diklaim'] ?? true)
                        <fieldset class="shrink-0">
                            <legend class="mb-1.5 text-xs font-semibold text-slate-500">Nilai final verifikator</legend>
                            <div class="inline-flex w-full rounded-xl bg-slate-100 p-1 sm:w-auto" role="group" aria-label="Pilih nilai final">
                                @foreach ([1, 2, 3] as $star)
                                    <label class="relative {{ $bisaUbah ? 'cursor-pointer' : 'cursor-not-allowed' }}">
                                        <input
                                            type="radio"
                                            name="nilai_{{ $item['indicator_kode'] }}"
                                            value="{{ $star }}"
                                            data-indicator-code="{{ $item['indicator_kode'] }}"
                                            data-weight="{{ $item['bobot'] }}"
                                            class="score-radio peer sr-only"
                                            @checked((int) $initialValue === $star)
                                            @disabled(!$bisaUbah)
                                        >
                                        <span class="inline-flex min-h-11 w-full items-center justify-center rounded-lg px-4 py-2 text-sm font-bold text-slate-600 transition hover:bg-white peer-checked:bg-maroon peer-checked:text-white peer-checked:shadow">
                                            {{ $star }}★
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @else
                        <div class="shrink-0 self-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3">
                            <p class="text-xs font-semibold text-slate-500">Tidak dinilai</p>
                            <p class="mt-0.5 max-w-[15rem] text-[11px] leading-relaxed text-slate-400">Inovator belum mengklaim indikator ini, sehingga tidak masuk perhitungan skor.</p>
                        </div>
                    @endif
                </div>

                @if (count($gateIndikator) > 0)
                    <div class="border-b border-amber-100 bg-amber-50/70 px-5 py-2.5 text-xs text-amber-900 sm:px-6">
                        @foreach ($gateIndikator as $temuan)
                            <p>• {{ $temuan['pesan'] ?? '' }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 p-4 sm:p-6 lg:grid-cols-2">
                    {{-- Bukti dokumen --}}
                    <section class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wide text-slate-600">Bukti yang Diunggah</h4>
                            <span class="rounded-full bg-white px-2 py-1 text-xs font-semibold text-slate-500 ring-1 ring-slate-200">{{ count($item['evidences'] ?? []) }} berkas</span>
                        </div>

                        @if (count($item['evidences'] ?? []) > 0)
                            <ul class="mt-3 space-y-2">
                                @foreach ($item['evidences'] as $evidence)
                                    <li class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="flex min-w-0 items-start gap-2.5">
                                            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-[10px] font-bold uppercase text-maroon">{{ strtoupper($evidence['tipe_file'] ?? 'FILE') }}</div>
                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-semibold text-slate-700">{{ $evidence['nama_asli'] }}</p>
                                                <p class="mt-1 text-xs text-slate-400">
                                                    {{ $evidence['ukuran_label'] ?? 'Ukuran tidak diketahui' }}
                                                    @if (!empty($evidence['tahun_dokumen']))
                                                        <span class="mx-1">·</span>Tahun {{ $evidence['tahun_dokumen'] }}
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                        <a href="{{ $evidence['url'] }}" target="_blank" rel="noopener"
                                            class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-maroon hover:bg-brand-50 sm:w-auto sm:shrink-0">
                                            Lihat Dokumen
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="mt-3 rounded-lg border border-dashed border-amber-300 bg-amber-50 p-4">
                                <p class="text-sm font-semibold text-amber-800">Belum ada bukti dokumen</p>
                                <p class="mt-1 text-xs leading-relaxed text-amber-700">Indikator ini belum memiliki berkas pendukung yang diunggah.</p>
                            </div>
                        @endif
                    </section>

                    {{-- Usulan AI --}}
                    <section class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-600">
                                <span class="text-base text-violet-600" aria-hidden="true">✦</span> Usulan AI
                            </h4>
                            <span class="rounded-full bg-violet-50 px-2 py-1 text-[11px] font-semibold text-violet-700">Pendukung</span>
                        </div>

                        @if (!$aiInfo)
                            <div class="mt-3 rounded-lg border border-dashed border-slate-200 bg-slate-50 p-4">
                                <p class="text-sm font-medium text-slate-600">Analisis AI belum tersedia</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-400">Belum ada hasil analisis untuk indikator ini.</p>
                            </div>
                        @else
                            <div class="mt-3 space-y-3">
                                @if ($aiLlm)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $confidenceClass }}">
                                            @if (($aiLlm['usulan_bintang'] ?? null) !== null)
                                                Usulan {{ $formatStars($aiLlm['usulan_bintang']) }}
                                            @else
                                                Tidak dapat dinilai
                                            @endif
                                        </span>
                                        @if ($confidence !== null && $confidence > 0)
                                            <span class="text-xs text-slate-500">Keyakinan {{ round($confidence * 100) }}%</span>
                                        @endif
                                    </div>
                                    @if (!empty($aiLlm['ringkasan']))
                                        <p class="text-sm leading-relaxed text-slate-600">{{ $aiLlm['ringkasan'] }}</p>
                                    @endif
                                    @if (!empty($aiLlm['fakta']))
                                        <div class="rounded-lg bg-slate-50 p-2.5 text-xs text-slate-700">
                                            <p class="font-semibold text-slate-600">Fakta ditemukan:</p>
                                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                                @foreach ($aiLlm['fakta'] as $fakta)
                                                    <li>{{ $fakta }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                    @if (!empty($aiLlm['catatan_kesenjangan']))
                                        <div class="rounded-lg bg-amber-50/70 p-2.5 text-xs text-amber-900">
                                            <p class="font-semibold">Catatan kesenjangan rubrik:</p>
                                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                                @foreach ($aiLlm['catatan_kesenjangan'] as $gap)
                                                    <li>{{ $gap }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                    @if ($confidenceLow)
                                        <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-800">Keyakinan AI relatif rendah. Periksa bukti secara mandiri sebelum menentukan nilai.</p>
                                    @endif
                                @else
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                        <span class="rounded-full bg-slate-200/80 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                                            {{ ($aiInfo['mesin'] ?? '') === 'ocr' ? 'Catatan OCR' : 'Mode Manual' }}
                                        </span>
                                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $aiInfo['ringkasan'] ?? 'Analisis manual diperlukan.' }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </section>
                </div>

                @if ($item['sudah_diklaim'] ?? true)
                    <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                        <label for="catatan_{{ $item['indicator_kode'] }}" class="mb-1.5 block text-xs font-semibold text-slate-600">Catatan Verifikator <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea
                            id="catatan_{{ $item['indicator_kode'] }}"
                            name="catatan[{{ $item['indicator_kode'] }}]"
                            rows="2"
                            @disabled(!$bisaUbah)
                            class="review-note w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-maroon focus:ring-2 focus:ring-brand-100"
                            placeholder="Tuliskan alasan atau catatan penilaian untuk indikator ini..."
                        >{{ $initialCatatan }}</textarea>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="font-semibold text-slate-700">Belum ada indikator penilaian</p>
                <p class="mt-1 text-sm text-slate-500">Data indikator untuk pengajuan ini belum tersedia.</p>
            </div>
        @endforelse
    </div>

    {{-- Tombol keputusan di bagian bawah --}}
    <div class="flex flex-wrap justify-end gap-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <a href="{{ route('verifikator.dashboard') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Kembali ke Dashboard</a>
        @if ($bisaUbah)
            <button type="button" id="btnSimpanKeputusanBawah" class="cursor-pointer rounded-lg bg-maroon px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-maroon-hover">
                Simpan Keputusan
            </button>
        @endif
    </div>

    @if ($bisaUbah)
        <form id="formKeputusan" method="POST" action="{{ route('verifikator.keputusan.store', ['submission' => $review['id']]) }}" hidden>
            @csrf
        </form>
    @endif
</div>

{{-- Dialog Minta Revisi --}}
<dialog id="modalRevisi" closedby="any" aria-labelledby="modalRevisiTitle" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-2xl">
    @if ($bisaTindak)
        <form method="POST" action="{{ route('verifikator.minta-revisi', ['submission' => $review['id']]) }}">
            @csrf
            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="modalRevisiTitle" class="text-lg font-bold text-slate-900">Minta Revisi Dokumen</h3>
                        <p class="mt-1 text-sm text-slate-500">Jelaskan bagian yang perlu diperbaiki oleh inovator.</p>
                    </div>
                    <button type="button" data-dialog-close="modalRevisi" class="cursor-pointer rounded-lg px-2 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">✕</button>
                </div>
                <label for="catatanRevisi" class="mt-4 mb-1.5 block text-xs font-semibold text-slate-600">Catatan revisi</label>
                <textarea id="catatanRevisi" name="catatan" rows="5" required minlength="5" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-maroon focus:ring-2 focus:ring-brand-100" placeholder="Contoh: Mohon unggah ulang SK Tim Pelaksana dengan kualitas dokumen yang lebih jelas."></textarea>
                <p id="pesanValidasiRevisi" class="mt-1 text-xs text-slate-400">Minimal 5 karakter.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" data-dialog-close="modalRevisi" class="cursor-pointer rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                    <button type="submit" id="btnKirimRevisi" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-40">Kirim Permintaan</button>
                </div>
            </div>
        </form>
    @endif
</dialog>

{{-- Dialog Tolak Pengajuan --}}
<dialog id="modalTolak" closedby="any" aria-labelledby="modalTolakTitle" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-2xl">
    @if ($bisaTindak)
        <form method="POST" action="{{ route('verifikator.tolak', ['submission' => $review['id']]) }}">
            @csrf
            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="modalTolakTitle" class="text-lg font-bold text-rose-700">Tolak Pengajuan</h3>
                        <p class="mt-1 text-sm text-slate-500">Penolakan bersifat final (mis. bukan kategori inovasi daerah, duplikat, atau di luar kewenangan Pemda).</p>
                    </div>
                    <button type="button" data-dialog-close="modalTolak" class="cursor-pointer rounded-lg px-2 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">✕</button>
                </div>
                <label for="catatanTolak" class="mt-4 mb-1.5 block text-xs font-semibold text-slate-600">Alasan penolakan</label>
                <textarea id="catatanTolak" name="catatan" rows="4" required minlength="5" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-100" placeholder="Jelaskan alasan objektif penolakan sesuai pedoman IID..."></textarea>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" data-dialog-close="modalTolak" class="cursor-pointer rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="cursor-pointer rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Tolak Pengajuan</button>
                </div>
            </div>
        </form>
    @endif
</dialog>

{{-- Dialog Konfirmasi Keputusan --}}
<dialog id="modalKonfirmasi" closedby="any" aria-labelledby="modalKonfirmasiTitle" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl p-0 shadow-2xl">
    <div class="p-6">
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-amber-50 text-xl font-bold text-amber-700">?</div>
        <h3 id="modalKonfirmasiTitle" class="mt-4 text-lg font-bold text-slate-900">Periksa kembali keputusan</h3>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">Pastikan nilai final setiap indikator sudah sesuai dengan bukti dan rubrik IID {{ $review['tahun'] }}. Keputusan yang disimpan akan dicatat di database.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close="modalKonfirmasi" class="cursor-pointer rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Periksa Lagi</button>
            <button type="button" id="btnKonfirmasiSimpan" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-hover">Ya, Lanjutkan</button>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalRevisi = document.getElementById('modalRevisi');
    const modalTolak = document.getElementById('modalTolak');
    const modalKonfirmasi = document.getElementById('modalKonfirmasi');
    const catatanRevisi = document.getElementById('catatanRevisi');
    const btnKirimRevisi = document.getElementById('btnKirimRevisi');
    const pesanValidasiRevisi = document.getElementById('pesanValidasiRevisi');

    const btnTentangAI = document.getElementById('btnTentangAI');
    const infoAI = document.getElementById('infoAI');
    btnTentangAI?.addEventListener('click', () => {
        infoAI.hidden = !infoAI.hidden;
        btnTentangAI.setAttribute('aria-expanded', String(!infoAI.hidden));
    });

    document.getElementById('btnMintaRevisi')?.addEventListener('click', () => {
        modalRevisi?.showModal();
        catatanRevisi?.focus();
    });

    document.getElementById('btnTolakPengajuan')?.addEventListener('click', () => {
        modalTolak?.showModal();
        document.getElementById('catatanTolak')?.focus();
    });

    catatanRevisi?.addEventListener('input', () => {
        const valid = catatanRevisi.value.trim().length >= 5;
        if (btnKirimRevisi) btnKirimRevisi.disabled = !valid;
        if (pesanValidasiRevisi) {
            pesanValidasiRevisi.textContent = valid ? 'Catatan sudah memenuhi panjang minimum.' : 'Minimal 5 karakter.';
            pesanValidasiRevisi.classList.toggle('text-emerald-600', valid);
            pesanValidasiRevisi.classList.toggle('text-slate-400', !valid);
        }
    });

    const scoreRadios = document.querySelectorAll('.score-radio');
    const totalScoreElement = document.getElementById('totalScore');
    const maxScoreElement = document.getElementById('maxScore');
    const ratedCountElement = document.getElementById('ratedCount');

    function updateScore() {
        let total = 0;
        let max = 0;
        let rated = 0;
        const indicators = new Map();

        scoreRadios.forEach((radio) => {
            const code = radio.dataset.indicatorCode;
            const weight = Number(radio.dataset.weight || 0);
            if (!indicators.has(code)) indicators.set(code, { weight, selected: null });
            if (radio.checked) indicators.get(code).selected = Number(radio.value);
        });

        indicators.forEach((ind) => {
            max += ind.weight * 3;
            if (ind.selected !== null) {
                total += ind.weight * ind.selected;
                rated += 1;
            }
        });

        if (totalScoreElement) totalScoreElement.textContent = String(total);
        if (maxScoreElement) maxScoreElement.textContent = String(max);
        if (ratedCountElement) ratedCountElement.textContent = String(rated);
    }

    scoreRadios.forEach((radio) => radio.addEventListener('change', updateScore));
    updateScore();

    const openConfirmation = () => modalKonfirmasi?.showModal();
    document.getElementById('btnSimpanKeputusan')?.addEventListener('click', openConfirmation);
    document.getElementById('btnSimpanKeputusanBawah')?.addEventListener('click', openConfirmation);

    function kirimKeputusan() {
        const form = document.getElementById('formKeputusan');
        if (!form) return;

        form.querySelectorAll('input[data-keputusan]').forEach((input) => input.remove());
        let indeks = 0;

        scoreRadios.forEach((radio) => {
            if (!radio.checked) return;
            const kode = radio.dataset.indicatorCode;
            const catatan = document.querySelector(`textarea[name="catatan[${kode}]"]`);
            const baris = {
                indicator_kode: kode,
                bintang_final: radio.value,
                catatan: catatan ? catatan.value.trim() : '',
            };
            Object.entries(baris).forEach(([kunci, nilai]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `keputusan[${indeks}][${kunci}]`;
                input.value = nilai;
                input.setAttribute('data-keputusan', '1');
                form.appendChild(input);
            });
            indeks += 1;
        });

        if (indeks === 0) {
            window.alert('Pilih nilai final untuk minimal satu indikator sebelum menyimpan.');
            return;
        }
        form.submit();
    }

    document.getElementById('btnKonfirmasiSimpan')?.addEventListener('click', () => {
        modalKonfirmasi?.close();
        kirimKeputusan();
    });

    const AI_BERJALAN = @json((bool) ($aiJalan ?? false));
    const urlAiStatus = @json(route('verifikator.review.ai-status', ['submission' => $review['id']]));

    if (AI_BERJALAN) {
        const timerAi = window.setInterval(async () => {
            if (document.hidden) return;
            try {
                const respons = await fetch(urlAiStatus, { headers: { Accept: 'application/json' } });
                if (!respons.ok) return;
                const data = await respons.json();
                if (data.berjalan === false) {
                    window.clearInterval(timerAi);
                    window.location.reload();
                }
            } catch {
                window.clearInterval(timerAi);
            }
        }, 3000);
    }
});
</script>
@endsection
