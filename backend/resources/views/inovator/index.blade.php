@extends('layouts.inovator')

@section('title', 'Pengajuan Saya - SIGAP Inovasi')

@section('content')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pengajuan Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola draft, pantau status, dan lengkapi bukti inovasi.</p>
        </div>

        <a href="{{ route('inovator.create') }}"
           class="rounded-lg bg-red-800 px-4 py-2 text-sm font-semibold text-white hover:bg-red-900">
            Buat Pengajuan
        </a>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([['label' => 'Draft', 'nilai' => $ringkasan['draft'], 'warna' => 'slate'], ['label' => 'Diproses', 'nilai' => $ringkasan['proses'], 'warna' => 'blue'], ['label' => 'Revisi', 'nilai' => $ringkasan['revisi'], 'warna' => 'amber'], ['label' => 'Diterima', 'nilai' => $ringkasan['selesai'], 'warna' => 'emerald']] as $kartu)
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ $kartu['label'] }}</p>
                <p class="mt-1 text-2xl font-bold text-{{ $kartu['warna'] }}-700">{{ $kartu['nilai'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Judul</th>
                    <th class="px-4 py-3">OPD</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse ($submissions as $s)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $s->kode }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $s->judul }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $s->opd }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                {{ ucfirst($s->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('inovator.show', $s) }}" class="text-sm font-medium text-red-800 hover:underline">
                                {{ $s->bolehDiubah() ? 'Lengkapi' : 'Lihat' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            Belum ada pengajuan. Mulai dengan membuat draft baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

@endsection
