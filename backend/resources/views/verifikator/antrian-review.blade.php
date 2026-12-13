@extends('layouts.app')

@section('title', 'Antrian Review - SIGAP Inovasi')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-400" aria-label="Breadcrumb">
        <a href="{{ route('verifikator.dashboard') }}" class="inline-flex items-center gap-1.5 hover:text-maroon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m3 11 9-8 9 8" />
                <path d="M5 10v10h14V10" />
                <path d="M9 20v-6h6v6" />
            </svg>
            <span>Dashboard</span>
        </a>
        <span class="text-slate-300">›</span>
        <span class="font-medium text-slate-700" aria-current="page">Antrian Review</span>
    </nav>

    {{-- Header --}}
    <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-[27px] font-bold tracking-tight text-slate-900">
                Antrian Review &amp; Pemrosesan AI
            </h1>
            <p class="mt-1.5 max-w-4xl text-[15px] leading-6 text-slate-500">
                Pantau progres analisis AI/LLM secara langsung dan tindak lanjuti berkas atau antrian yang gagal diproses.
            </p>
        </div>

        <button
            id="retry-all-button"
            type="button"
            class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg bg-maroon px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
        >
            Retry Semua (0)
        </button>
    </div>

    {{-- Progres Analisis AI / LLM yang Sedang Berjalan --}}
    <section
        id="ai-progress-section"
        class="{{ empty($activeAiJobs) ? 'hidden' : '' }} rounded-xl border border-amber-200 bg-amber-50/50 p-5"
        aria-live="polite"
    >
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <svg class="h-5 w-5 animate-spin text-maroon" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                </svg>
                <h2 class="text-sm font-bold text-slate-900">Analisis AI / LLM Sedang Berjalan</h2>
            </div>
            <span id="ai-progress-count" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                {{ count($activeAiJobs ?? []) }} proses berjalan
            </span>
        </div>
        <div id="ai-progress-list" class="space-y-3"></div>
    </section>

    {{-- Result info --}}
    <div class="flex items-center justify-between">
        <p id="result-info" class="text-sm text-slate-500"></p>
    </div>

    {{-- Failed document list --}}
    <div
        class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
        id="failed-document-list"
    ></div>

    {{-- Pagination --}}
    <div id="pagination-container" class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-6 py-4 text-xs text-slate-500 sm:flex-row">
        <p id="pagination-info" class="text-sm text-slate-500"></p>
        <div id="pagination-buttons" class="flex items-center gap-2"></div>
    </div>

    {{-- Footer note --}}
    <p class="text-xs leading-5 text-slate-400">
        File terproteksi kata sandi atau yang telah mencapai batas 3 percobaan tidak dapat diproses ulang dan perlu diunggah ulang oleh inovator.
    </p>
</div>

<script>
(function () {
    const failedDocuments = @json($failedDocuments);
    let activeAiJobs = @json($activeAiJobs ?? []);
    const aiProgressUrl = @json(route('verifikator.antrian-review.ai-progress'));
    const retryUrl = @json(route('verifikator.antrian-review.retry'));
    let hadActiveAiJobs = activeAiJobs.length > 0;
    let processingIds = [];
    let currentPage = 1;
    const itemsPerPage = 5;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function safeUrl(url) {
        if (!url || typeof url !== 'string') return null;
        return (url.startsWith('/') || url.startsWith('https://') || url.startsWith('http://')) ? url : null;
    }

    function itemUid(item) {
        return item.uid || `${item.jenis}:${item.id}`;
    }

    function errorIcon(type) {
        if (type === 'timeout') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/></svg>';
        }
        if (type === 'text') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>';
        }
        return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>';
    }

    const retryIconSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>';
    const mailIconSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>';

    function getTotalPages() {
        return Math.max(1, Math.ceil(failedDocuments.length / itemsPerPage));
    }

    function kirimRetry(items) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        return fetch(retryUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                ids: items.filter(Boolean).map((item) => ({ id: item.id, jenis: item.jenis })),
            }),
        })
            .then((res) => res.json().catch(() => ({})))
            .then((data) => {
                if (data.ok) {
                    window.location.reload();
                } else {
                    window.alert(data.message || 'Proses ulang gagal.');
                }
            })
            .catch(() => {
                window.alert('Proses ulang gagal. Silakan coba lagi.');
            });
    }

    function handleRetry(uid) {
        if (processingIds.includes(uid)) return;
        const item = failedDocuments.find((d) => itemUid(d) === uid);
        if (!item) return;

        processingIds.push(uid);
        renderPage();
        kirimRetry([item]).finally(() => {
            processingIds = processingIds.filter((id) => id !== uid);
            renderPage();
        });
    }

    function handleRetryAll() {
        const retryable = failedDocuments.filter((item) => item.canRetry);
        if (retryable.length === 0) return;

        const retryUids = retryable.map((item) => itemUid(item));
        processingIds = [...new Set([...processingIds, ...retryUids])];
        renderPage();
        kirimRetry(retryable).finally(() => {
            processingIds = processingIds.filter((uid) => !retryUids.includes(uid));
            renderPage();
        });
    }

    function handleRequestUpload(uid) {
        const item = failedDocuments.find((d) => itemUid(d) === uid);
        const target = safeUrl(item?.reviewUrl);
        if (target) {
            window.location.href = target;
            return;
        }
        window.alert('Silakan buka pengajuan terkait untuk meminta inovator mengunggah ulang berkas.');
    }

    function renderPage() {
        const totalPages = getTotalPages();
        if (currentPage > totalPages) currentPage = totalPages;

        const startIndex = (currentPage - 1) * itemsPerPage;
        const pageItems = failedDocuments.slice(startIndex, startIndex + itemsPerPage);
        const retryableCount = failedDocuments.filter((item) => item.canRetry).length;
        const isProcessingAll = processingIds.length > 0;

        const listContainer = document.getElementById('failed-document-list');
        const retryAllButton = document.getElementById('retry-all-button');
        const resultInfo = document.getElementById('result-info');
        const paginationInfo = document.getElementById('pagination-info');
        const paginationButtons = document.getElementById('pagination-buttons');
        const paginationContainer = document.getElementById('pagination-container');

        if (retryAllButton) {
            retryAllButton.disabled = isProcessingAll || retryableCount === 0;
            retryAllButton.innerHTML = `${retryIconSvg} ${isProcessingAll ? 'Memproses...' : `Retry Semua (${retryableCount})`}`;
        }

        const endIndex = Math.min(startIndex + itemsPerPage, failedDocuments.length);
        if (resultInfo) {
            resultInfo.innerHTML = `Menampilkan <span class="font-semibold text-slate-800">${failedDocuments.length === 0 ? 0 : startIndex + 1}</span> - <span class="font-semibold text-slate-800">${endIndex}</span> dari <span class="font-semibold text-slate-800">${failedDocuments.length}</span> dokumen bermasalah`;
        }

        if (!listContainer) return;

        if (pageItems.length === 0) {
            listContainer.innerHTML = '<div class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada dokumen atau job antrian yang gagal diproses.</div>';
        } else {
            listContainer.innerHTML = pageItems.map((item, index) => {
                const uid = itemUid(item);
                const isProcessing = processingIds.includes(uid);
                const borderClass = index !== pageItems.length - 1 ? 'border-b border-slate-200' : '';

                return `
                    <div class="flex flex-col gap-5 px-5 py-5 transition ${borderClass}">
                        <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                            <div class="flex min-w-0 flex-1 items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-600">
                                    ${errorIcon(item.icon)}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        <h2 class="text-[15px] font-bold text-slate-800">${escapeHtml(item.fileName)}</h2>
                                        <span class="text-xs text-slate-400">${escapeHtml(item.fileSize)}</span>
                                    </div>
                                    <p class="mt-1 text-[13px] text-slate-500">
                                        <span class="font-medium">${escapeHtml(item.submissionId)}</span>
                                        <span class="mx-1.5">·</span>${escapeHtml(item.innovationName)}
                                        <span class="mx-1.5">·</span>${escapeHtml(item.indicator)}
                                    </p>
                                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-100 px-2.5 py-1 text-xs font-medium text-brand-600">
                                            <span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>
                                            ${escapeHtml(item.errorType)}
                                        </span>
                                        <span class="text-sm text-slate-600">${escapeHtml(item.description)}</span>
                                    </div>
                                    <div class="mt-2 text-xs text-slate-500">
                                        ${escapeHtml(item.attempt)}
                                        <span class="mx-1.5">·</span>
                                        <span class="${item.lastAttempt ? 'font-medium text-brand-600' : ''}">${escapeHtml(item.failedAt)}</span>
                                        ${item.lastAttempt ? '<span class="mx-1.5">·</span><span class="font-medium text-brand-600">Batas percobaan tercapai</span>' : ''}
                                    </div>
                                </div>
                            </div>
                            <div class="flex shrink-0 justify-end xl:pl-6">
                                ${item.canRetry
                                    ? `<button type="button" ${isProcessing ? 'disabled' : ''} data-retry-uid="${escapeHtml(uid)}" class="inline-flex min-w-[180px] cursor-pointer items-center justify-center gap-2 rounded-lg bg-maroon px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60">${retryIconSvg} ${isProcessing ? 'Memproses...' : escapeHtml(item.retryLabel)}</button>`
                                    : `<button type="button" data-request-uid="${escapeHtml(uid)}" class="inline-flex min-w-[180px] cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-maroon hover:bg-brand-50 hover:text-maroon">${mailIconSvg} ${escapeHtml(item.retryLabel)}</button>`
                                }
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        if (paginationContainer) {
            paginationContainer.classList.toggle('hidden', failedDocuments.length === 0);
        }
        if (paginationInfo) {
            paginationInfo.innerHTML = `Halaman <span class="font-semibold text-slate-800">${currentPage}</span> dari <span class="font-semibold text-slate-800">${totalPages}</span>`;
        }
        if (paginationButtons) {
            const pages = Array.from({ length: totalPages }, (_, i) => i + 1);
            paginationButtons.innerHTML = `
                <button type="button" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''} class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-600 transition hover:bg-maroon hover:text-white disabled:cursor-not-allowed disabled:opacity-40">←</button>
                ${pages.map((p) => `<button type="button" data-page="${p}" class="flex h-9 min-w-9 cursor-pointer items-center justify-center rounded-lg px-3 text-sm font-medium transition ${currentPage === p ? 'bg-maroon text-white' : 'border border-slate-300 bg-white text-slate-600 hover:bg-maroon hover:text-white'}">${p}</button>`).join('')}
                <button type="button" data-page="${currentPage + 1}" ${currentPage === totalPages ? 'disabled' : ''} class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-600 transition hover:bg-maroon hover:text-white disabled:cursor-not-allowed disabled:opacity-40">→</button>
            `;
        }
    }

    function renderAiProgress() {
        const section = document.getElementById('ai-progress-section');
        const list = document.getElementById('ai-progress-list');
        const countBadge = document.getElementById('ai-progress-count');
        if (!section || !list) return;

        if (!activeAiJobs || activeAiJobs.length === 0) {
            section.classList.add('hidden');
            list.innerHTML = '';
            return;
        }

        section.classList.remove('hidden');
        if (countBadge) countBadge.textContent = `${activeAiJobs.length} proses berjalan`;

        list.innerHTML = activeAiJobs.map((job) => {
            const persen = Math.max(0, Math.min(100, Number(job.persen || 0)));
            const linkReview = safeUrl(job.reviewUrl) || '#';

            return `
                <div class="rounded-xl border border-amber-200/80 bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                                    <span class="h-2 w-2 animate-ping rounded-full bg-amber-500"></span>
                                    ${escapeHtml(job.tahap || 'Memproses AI')}
                                </span>
                                <span class="font-mono text-xs text-slate-400">${escapeHtml(job.kode)}</span>
                                <span class="text-xs text-slate-400">· ${escapeHtml(job.opd || '')}</span>
                            </div>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">${escapeHtml(job.judul)}</p>
                            <p class="mt-0.5 text-xs text-slate-500">${escapeHtml(job.detail || 'Sedang diproses oleh worker...')}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <span class="text-sm font-bold text-maroon">${persen}%</span>
                            <a href="${escapeHtml(linkReview)}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-maroon/40 hover:text-maroon">
                                Lihat Review →
                            </a>
                        </div>
                    </div>
                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-maroon to-amber-600 transition-all duration-500" style="width: ${persen}%"></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function pollAiProgress() {
        if (document.hidden) {
            window.setTimeout(pollAiProgress, 6000);
            return;
        }
        try {
            const res = await fetch(aiProgressUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            activeAiJobs = Array.isArray(data.jobs) ? data.jobs : [];
            renderAiProgress();

            if (hadActiveAiJobs && activeAiJobs.length === 0) {
                window.location.reload();
                return;
            }
            hadActiveAiJobs = activeAiJobs.length > 0;
        } catch {
            // Abaikan gangguan jaringan sementara.
        } finally {
            window.setTimeout(pollAiProgress, activeAiJobs.length > 0 ? 1500 : 6000);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Delegasi event pada container nyata #failed-document-list
        document.getElementById('failed-document-list')?.addEventListener('click', (e) => {
            const retryBtn = e.target.closest('[data-retry-uid]');
            if (retryBtn) {
                handleRetry(retryBtn.getAttribute('data-retry-uid'));
                return;
            }
            const reqBtn = e.target.closest('[data-request-uid]');
            if (reqBtn) {
                handleRequestUpload(reqBtn.getAttribute('data-request-uid'));
            }
        });

        document.getElementById('retry-all-button')?.addEventListener('click', handleRetryAll);

        document.getElementById('pagination-buttons')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-page]');
            if (!btn || btn.disabled) return;
            const target = Number(btn.getAttribute('data-page'));
            currentPage = Math.min(Math.max(target, 1), getTotalPages());
            renderPage();
        });

        renderAiProgress();
        renderPage();
        window.setTimeout(pollAiProgress, activeAiJobs.length > 0 ? 1500 : 6000);
    });
})();
</script>
@endsection
