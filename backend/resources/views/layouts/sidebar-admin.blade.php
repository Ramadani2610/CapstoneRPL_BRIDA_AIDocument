@php
    $user = auth()->user();
    $userName = $user?->name ?? 'Administrator';
    $userInstansi = $user?->instansi ?: 'BRIDA Kota Makassar';
    $profileRoute = 'admin.profile';
@endphp

<aside
    id="sidebar"
    class="fixed left-0 top-16 bottom-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col overflow-hidden border-r border-line bg-white shadow-xl transition-transform duration-300 ease-in-out lg:static lg:z-0 lg:h-full lg:translate-x-0 lg:shadow-none"
>
    {{-- Logo BRIDA — mobile only --}}
    <div class="flex h-20 shrink-0 items-center justify-center overflow-hidden border-b border-line px-6 lg:hidden">
        <img
            src="{{ asset('images/logo-brida.png') }}"
            alt="Logo BRIDA"
            class="h-10 max-h-10 w-auto max-w-full object-contain"
            onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('hidden');"
        >
        <span class="hidden rounded-md bg-maroon px-3 py-1.5 text-sm font-bold text-white">BRIDA</span>
    </div>

    {{-- Menu --}}
    <div class="flex-1 overflow-y-auto py-4">
        <nav class="flex flex-col gap-1 px-4" aria-label="Navigasi administrator">
            <a
                href="{{ route('admin.dashboard') }}"
                class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                    {{ request()->is('admin/dashboard')
                        ? 'bg-maroon text-white'
                        : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
            >
                <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                    <rect x="14" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                    <rect x="3" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                    <rect x="14" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                </svg>
                <span>Dashboard</span>
            </a>

            <a
                href="{{ route('admin.indikator.index') }}"
                class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                    {{ request()->is('admin/indikator*')
                        ? 'bg-maroon text-white'
                        : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
            >
                <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5h18M6 12h12M10 19h4"/>
                </svg>
                <span>Indikator &amp; Parameter</span>
            </a>

            <a
                href="{{ route('verifikator.dashboard') }}"
                class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                    {{ request()->is('verifikator/dashboard') || request()->is('verifikator/review*')
                        ? 'bg-maroon text-white'
                        : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
            >
                <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Antrian Review</span>
            </a>

            <a
                href="{{ route('verifikator.antrian-review') }}"
                class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                    {{ request()->is('verifikator/antrian-review*') || request()->is('verifikator/gagal-diproses*')
                        ? 'bg-maroon text-white'
                        : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
            >
                <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5h6m-7 0a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 11h6M9 15h4"/>
                </svg>
                <span>Pemrosesan AI</span>
            </a>

            <a
                href="{{ route('verifikator.riwayat-audit') }}"
                class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                    {{ request()->is('verifikator/riwayat-audit*')
                        ? 'bg-maroon text-white'
                        : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
            >
                <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V9z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3v6h6M8 13h8M8 17h5"/>
                </svg>
                <span>Riwayat Audit</span>
            </a>

            <a
                href="{{ route('admin.pengguna.index') }}"
                class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                    {{ request()->is('admin/pengguna*')
                        ? 'bg-maroon text-white'
                        : 'text-slate-600 hover:bg-brand-50 hover:text-maroon' }}"
            >
                <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="9" cy="8" r="3.5" stroke-width="1.8" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 20c0-3.314 2.686-6 6-6s6 2.686 6 6"/>
                    <circle cx="17" cy="9" r="2.5" stroke-width="1.8" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 19c0-2.21-1.79-4-4-4"/>
                </svg>
                <span>Manajemen Pengguna</span>
            </a>
        </nav>
    </div>

    {{-- Profil & Logout --}}
    <div class="shrink-0 border-t border-line bg-slate-50 p-4">
        <div class="flex flex-col gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route($profileRoute) }}" title="Profil" aria-label="Buka Profil">
                    <x-avatar :user="$user" size="md" shape="rounded" class="shadow-sm" />
                </a>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $userName }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $userInstansi }}</p>
                </div>
            </div>

            <a
                href="{{ route($profileRoute) }}"
                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"/>
                </svg>
                <span>Profil</span>
            </a>

            <button
                type="button"
                data-dialog-open="logoutModal"
                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-maroon bg-white px-4 py-2 text-sm font-medium text-maroon shadow-sm transition-all hover:bg-maroon hover:text-white"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12H3m0 0l4-4m-4 4l4 4"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 4h4a2 2 0 012 2v12a2 2 0 01-2 2h-4"/>
                </svg>
                <span>Keluar</span>
            </button>
        </div>
    </div>
</aside>
