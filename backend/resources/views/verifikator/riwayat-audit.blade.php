@extends('layouts.app')

@section('title', 'Riwayat Audit & Log Keputusan')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('verifikator.dashboard') }}" class="hover:text-maroon">Dashboard</a>
        <span>/</span>
        <span class="font-medium text-slate-800" aria-current="page">Riwayat Audit</span>
    </nav>

    {{-- Header --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Riwayat Audit &amp; Log Keputusan
            </h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                Jejak lengkap setiap tindakan verifikator, inovator, admin, dan proses otomatis sistem.
            </p>
        </div>

        <button
            id="btnExportCsv"
            type="button"
            class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-maroon hover:text-white"
        >
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            Ekspor CSV
        </button>
    </div>

    {{-- Filter & Search --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter tipe aktor">
                @foreach (['Semua', 'Verifikator', 'AI', 'Sistem', 'Inovator', 'Admin'] as $filter)
                    <button
                        type="button"
                        data-filter="{{ $filter }}"
                        class="filter-button cursor-pointer rounded-full px-4 py-2 text-sm font-medium transition {{ $filter === 'Semua' ? 'bg-maroon text-white' : 'bg-slate-100 text-slate-600 hover:bg-maroon hover:text-white' }}"
                    >
                        {{ $filter }}
                    </button>
                @endforeach
            </div>

            <div class="relative w-full xl:max-w-sm">
                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.35-4.35" />
                </svg>
                <label for="searchInput" class="sr-only">Cari aktivitas audit</label>
                <input
                    id="searchInput"
                    type="search"
                    placeholder="Cari aksi, ID, atau aktor"
                    class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-maroon focus:ring-2 focus:ring-brand-100"
                >
            </div>
        </div>
    </div>

    {{-- Result Info --}}
    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-500">
            Menampilkan <span id="showingCount" class="font-semibold text-slate-800">0</span>
            dari <span id="totalCount" class="font-semibold text-slate-800">0</span> aktivitas
        </p>

        <button id="resetButton" type="button" class="hidden cursor-pointer text-sm font-medium text-maroon hover:text-maroon-hover">
            Reset filter
        </button>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel riwayat audit">
            <table class="min-w-[960px] w-full">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        <th scope="col" class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu</th>
                        <th scope="col" class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Aktor</th>
                        <th scope="col" class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        <th scope="col" class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Objek</th>
                        <th scope="col" class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Keterangan</th>
                    </tr>
                </thead>
                <tbody id="auditTableBody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>

        <div id="paginationContainer" class="hidden flex-col gap-3 border-t border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-sm text-slate-500">
                Menampilkan <span id="paginationStart" class="font-semibold text-slate-800">0</span>
                - <span id="paginationEnd" class="font-semibold text-slate-800">0</span>
                dari <span id="paginationTotal" class="font-semibold text-slate-800">0</span> aktivitas
            </p>
            <div id="paginationButtons" class="flex items-center justify-center gap-1.5"></div>
        </div>
    </div>
</div>

<script>
(function () {
    const auditData = @json($auditData);
    const itemsPerPage = 10;
    let activeFilter = 'Semua';
    let search = '';
    let currentPage = 1;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function actorBadgeStyle(type) {
        switch (type) {
            case 'AI': return 'bg-violet-50 text-violet-700 ring-violet-200';
            case 'Inovator': return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
            case 'Admin': return 'bg-amber-50 text-amber-700 ring-amber-200';
            case 'Verifikator': return 'bg-blue-50 text-blue-700 ring-blue-200';
            default: return 'bg-slate-100 text-slate-700 ring-slate-200';
        }
    }

    function getFilteredData() {
        const keyword = search.toLowerCase().trim();
        return auditData.filter((item) => {
            const matchesFilter = activeFilter === 'Semua' || item.actorType === activeFilter;
            const matchesSearch = !keyword
                || String(item.actor).toLowerCase().includes(keyword)
                || String(item.action).toLowerCase().includes(keyword)
                || String(item.object).toLowerCase().includes(keyword)
                || String(item.description).toLowerCase().includes(keyword);
            return matchesFilter && matchesSearch;
        });
    }

    function renderPagination(filteredData, totalPages) {
        const container = document.getElementById('paginationContainer');
        const buttons = document.getElementById('paginationButtons');
        const startIdx = filteredData.length === 0 ? 0 : (currentPage - 1) * itemsPerPage + 1;
        const endIdx = Math.min(currentPage * itemsPerPage, filteredData.length);

        document.getElementById('paginationStart').textContent = String(startIdx);
        document.getElementById('paginationEnd').textContent = String(endIdx);
        document.getElementById('paginationTotal').textContent = String(filteredData.length);

        if (totalPages <= 1) {
            container.classList.add('hidden');
            container.classList.remove('flex');
            return;
        }

        container.classList.remove('hidden');
        container.classList.add('flex');

        const pages = Array.from({ length: totalPages }, (_, i) => i + 1);
        buttons.innerHTML = `
            <button type="button" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''} aria-label="Halaman sebelumnya" class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-600 transition hover:bg-maroon hover:text-white disabled:cursor-not-allowed disabled:opacity-40">←</button>
            ${pages.map((p) => `<button type="button" data-page="${p}" aria-label="Halaman ${p}" class="flex h-9 min-w-9 cursor-pointer items-center justify-center rounded-lg px-3 text-sm font-medium transition ${currentPage === p ? 'bg-maroon text-white' : 'border border-slate-300 bg-white text-slate-600 hover:bg-maroon hover:text-white'}">${p}</button>`).join('')}
            <button type="button" data-page="${currentPage + 1}" ${currentPage === totalPages ? 'disabled' : ''} aria-label="Halaman berikutnya" class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-600 transition hover:bg-maroon hover:text-white disabled:cursor-not-allowed disabled:opacity-40">→</button>
        `;
    }

    function renderTable() {
        const filteredData = getFilteredData();
        const totalPages = Math.max(1, Math.ceil(filteredData.length / itemsPerPage));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIndex = (currentPage - 1) * itemsPerPage;
        const pageItems = filteredData.slice(startIndex, startIndex + itemsPerPage);
        const tableBody = document.getElementById('auditTableBody');

        document.getElementById('showingCount').textContent = String(pageItems.length);
        document.getElementById('totalCount').textContent = String(filteredData.length);
        document.getElementById('resetButton').classList.toggle('hidden', activeFilter === 'Semua' && !search);

        if (filteredData.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="5" class="px-5 py-12 text-center"><div class="text-sm font-medium text-slate-700">Tidak ada aktivitas ditemukan</div><p class="mt-1 text-sm text-slate-400">Coba ubah kata kunci pencarian atau filter aktor.</p></td></tr>';
            renderPagination(filteredData, 1);
            return;
        }

        tableBody.innerHTML = pageItems.map((item) => `
            <tr class="transition hover:bg-brand-50">
                <td class="whitespace-nowrap px-5 py-4 align-top">
                    <div class="text-sm font-medium text-slate-800">${escapeHtml(item.time)}</div>
                    <div class="mt-1 text-xs text-slate-400">${escapeHtml(item.date)}</div>
                </td>
                <td class="px-5 py-4 align-top">
                    <div class="flex flex-col items-start gap-1.5">
                        <span class="text-sm font-medium text-slate-800">${escapeHtml(item.actor)}</span>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ${actorBadgeStyle(item.actorType)}">${escapeHtml(item.actorType)}</span>
                    </div>
                </td>
                <td class="px-5 py-4 align-top"><span class="text-sm font-medium text-slate-700">${escapeHtml(item.action)}</span></td>
                <td class="px-5 py-4 align-top"><span class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-medium text-slate-700">${escapeHtml(item.object)}</span></td>
                <td class="max-w-md px-5 py-4 align-top"><p class="text-sm leading-6 text-slate-500">${escapeHtml(item.description)}</p></td>
            </tr>
        `).join('');

        renderPagination(filteredData, totalPages);
    }

    function setFilter(filter) {
        activeFilter = filter;
        currentPage = 1;
        document.querySelectorAll('.filter-button').forEach((btn) => {
            const active = btn.dataset.filter === filter;
            btn.className = active
                ? 'filter-button cursor-pointer rounded-full bg-maroon px-4 py-2 text-sm font-medium text-white transition'
                : 'filter-button cursor-pointer rounded-full bg-slate-100 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-maroon hover:text-white';
        });
        renderTable();
    }

    function exportCSV() {
        const filteredData = getFilteredData();
        const header = ['Waktu', 'Aktor', 'Tipe Aktor', 'Aksi', 'Objek', 'Keterangan'];
        const rows = filteredData.map((item) => [
            `${item.date} ${item.time}`,
            item.actor,
            item.actorType,
            item.action,
            item.object,
            item.description,
        ]);

        const escapeCsvCell = (value) => {
            let str = String(value ?? '');
            if (/^[=+\-@\t\r]/.test(str)) str = "'" + str;
            return `"${str.replace(/"/g, '""')}"`;
        };

        const csv = [header, ...rows].map((row) => row.map(escapeCsvCell).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);

        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', 'riwayat-audit.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.filter-button').forEach((btn) => {
            btn.addEventListener('click', () => setFilter(btn.dataset.filter));
        });

        document.getElementById('searchInput')?.addEventListener('input', (e) => {
            search = e.target.value;
            currentPage = 1;
            renderTable();
        });

        document.getElementById('resetButton')?.addEventListener('click', () => {
            search = '';
            document.getElementById('searchInput').value = '';
            setFilter('Semua');
        });

        document.getElementById('btnExportCsv')?.addEventListener('click', exportCSV);

        document.getElementById('paginationButtons')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-page]');
            if (!btn || btn.disabled) return;
            currentPage = Number(btn.getAttribute('data-page'));
            renderTable();
        });

        renderTable();
    });
})();
</script>
@endsection
