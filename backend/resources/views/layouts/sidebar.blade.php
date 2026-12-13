@php
    $user = auth()->user();
    $isInovator = request()->is('inovator*');
    $userName = $user?->name ?? 'Pengguna SIGAP';
    $userRoleSub = $user?->instansi ?: ($isInovator ? 'Inovator · BRIDA Kota Makassar' : 'Verifikator BRIDA');
    $profileRoute = match ($user?->role) {
        'inovator' => 'inovator.profile',
        'verifikator' => 'verifikator.profile',
        'admin' => 'admin.profile',
        default => 'login',
    };
@endphp

<aside
    id="sidebar"
    class="fixed left-0 top-16 bottom-0 z-40 w-64 -translate-x-full border-r border-line bg-white shadow-xl transition-transform duration-300 ease-in-out lg:static lg:z-auto lg:h-full lg:translate-x-0 lg:shadow-none">
    <div class="flex h-full flex-col">

        {{-- Logo Mobile --}}
        <div class="flex h-20 shrink-0 items-center justify-center border-b border-line px-6 lg:hidden">
            <img
                src="{{ asset('images/logo-brida.png') }}"
                alt="Logo BRIDA"
                class="h-10 w-auto object-contain"
                onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('hidden');">
            <span class="hidden rounded-md bg-maroon px-3 py-1.5 text-sm font-bold text-white">
                SIGAP Inovasi
            </span>
        </div>

        {{-- Menu --}}
        <nav class="flex-1 overflow-y-auto p-4 pt-6" aria-label="Navigasi utama">
            @if ($isInovator)
                <p class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Inovator
                </p>

                <div class="space-y-1">
                    <a
                        href="{{ route('inovator.dashboard') }}"
                        class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('inovator') || request()->is('inovator/dashboard')
                                ? 'bg-maroon text-white'
                                : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}">
                        <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                            <rect x="14" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                            <rect x="3" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                            <rect x="14" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a
                        href="{{ route('inovator.pengajuan.baru') }}"
                        class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('inovator/pengajuan/baru*') || request()->is('inovator/buat*')
                                ? 'bg-maroon text-white'
                                : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}">
                        <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3v6h6M12 11v6M9 14h6" />
                        </svg>
                        <span>Pengajuan Baru</span>
                    </a>

                    <a
                        href="{{ route('inovator.riwayat') }}"
                        class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('inovator/riwayat*')
                                ? 'bg-maroon text-white'
                                : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}">
                        <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                            <path d="M12 7v5l3 2" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>Riwayat Status</span>
                    </a>
                </div>
            @else
                <p class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Verifikator
                </p>

                <div class="space-y-1">
                    <a
                        href="{{ route('verifikator.dashboard') }}"
                        class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('verifikator/dashboard') || request()->is('verifikator/review*')
                                ? 'bg-maroon text-white'
                                : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}">
                        <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                            <rect x="14" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                            <rect x="3" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                            <rect x="14" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a
                        href="{{ route('verifikator.antrian-review') }}"
                        class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('verifikator/antrian-review*') || request()->is('verifikator/gagal-diproses*')
                                ? 'bg-maroon text-white'
                                : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}">
                        <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5h6m-7 0a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2m-6 5l2 2 4-4" />
                        </svg>
                        <span>Pemrosesan AI</span>
                    </a>

                    <a
                        href="{{ route('verifikator.riwayat-audit') }}"
                        class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('verifikator/riwayat-audit*')
                                ? 'bg-maroon text-white'
                                : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}">
                        <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                            <path d="M12 7v5l3 2" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>Riwayat Audit</span>
                    </a>
                </div>
            @endif
        </nav>

        {{-- Profile + Logout --}}
        <div class="border-t border-line bg-slate-50 p-4">
            <div class="mb-3 flex items-center gap-3">
                <a href="{{ route($profileRoute) }}" title="Profil" aria-label="Buka Profil">
                    <x-avatar :user="$user" size="md" shape="rounded" class="shadow-sm" />
                </a>

                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $userName }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $userRoleSub }}</p>
                </div>
            </div>

            <a
                href="{{ route($profileRoute) }}"
                class="mb-2 flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-100">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                </svg>
                <span>Profil</span>
            </a>

            <button
                type="button"
                data-dialog-open="logoutModal"
                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-maroon bg-white px-3 py-2 text-sm font-medium text-maroon shadow-sm transition hover:bg-maroon hover:text-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12H3m0 0l4-4m-4 4l4 4" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 4h4a2 2 0 012 2v12a2 2 0 01-2 2h-4" />
                </svg>
                <span>Keluar</span>
            </button>
        </div>
    </div>
</aside>
