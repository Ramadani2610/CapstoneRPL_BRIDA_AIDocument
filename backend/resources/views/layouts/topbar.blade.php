@php
$user = auth()->user();

$userName = $user?->name ?? 'Pengguna SIGAP';

$words = preg_split('/\s+/', trim($userName));

$initials = count($words) >= 2
? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
: strtoupper(substr($words[0] ?? 'U', 0, 2));

$roleBadge = match ($user?->role) {
'inovator' => 'Inovator',
'verifikator' => 'Verifikator',
'admin' => 'Admin',
default => 'Pengguna',
};

$profileRoute = match ($user?->role) {
'inovator' => 'inovator.profile',
'verifikator' => 'verifikator.profile',
'admin' => 'admin.profile',
default => 'login',
};
@endphp

<header class="sticky top-0 z-50 h-16 shrink-0 border-b border-line bg-white">
    <div class="flex h-full items-center justify-between px-4 sm:px-5 lg:px-8">

        {{-- Kiri --}}
        <div class="flex min-w-0 items-center gap-3 sm:gap-4">

            {{-- Tombol Menu Mobile --}}
            <button
                id="mobileMenuButton"
                type="button"
                onclick="toggleSidebar()"
                aria-label="Buka menu"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 transition hover:bg-brand-50 hover:text-brand-600 lg:hidden">
                <svg
                    id="menuOpenIcon"
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M4 6h16M4 12h16M4 18h16" />
                </svg>

                <svg
                    id="menuCloseIcon"
                    class="hidden h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>

            {{-- Logo --}}
            <img
                src="{{ asset('images/logo-brida.png') }}"
                alt="SIGAP Inovasi"
                class="h-8 w-auto object-contain sm:h-9"
                onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('hidden');">
            <span class="hidden rounded-md bg-[#7a161a] px-2.5 py-1 text-sm font-bold text-white">
                SIGAP Inovasi
            </span>

            <div class="hidden h-6 w-px bg-line sm:block"></div>

            <span class="hidden text-sm font-medium text-muted sm:block">
                Sistem Informasi SIGAP Inovasi
            </span>
        </div>

        {{-- Kanan --}}
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">

            {{-- Role --}}
            <span class="hidden items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-600 sm:inline-flex">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                {{ $roleBadge }}
            </span>

            {{-- Notification --}}
            <button
                type="button"
                class="relative flex h-10 w-10 items-center justify-center rounded-full text-muted transition hover:bg-brand-50 hover:text-brand-600"
                title="Notifikasi">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M15 17h5l-1.5-1.5A2 2 0 0118 14v-3a6 6 0 00-12 0v3a2 2 0 01-.5 1.5L4 17h5m6 0a3 3 0 01-6 0" />
                </svg>

                <span class="absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#7a161a] px-1 text-[9px] font-bold text-white">
                    2
                </span>
            </button>
            {{-- Profile --}}
            <a
                href="{{ route($profileRoute) }}"
                class="flex h-10 w-10 items-center justify-center rounded-full bg-[#7a161a] text-sm font-bold text-white transition hover:bg-[#5a1013]"
                title="Profil"
                aria-label="Buka Profil">
                {{ $initials }}
            </a>
        </div>
    </div>
</header>