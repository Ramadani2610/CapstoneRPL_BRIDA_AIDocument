@php
    $user = auth()->user();

    $roleBadge = match ($user?->role) {
        'inovator' => 'Inovator',
        'verifikator' => 'Verifikator',
        'admin' => 'Administrator',
        default => 'Pengguna',
    };

    $profileRoute = match ($user?->role) {
        'inovator' => 'inovator.profile',
        'verifikator' => 'verifikator.profile',
        'admin' => 'admin.profile',
        default => 'login',
    };

    $notifItems = $topbarNotifItems ?? [];
@endphp

<header class="sticky top-0 z-50 h-16 shrink-0 border-b border-line bg-white">
    <div class="flex h-full items-center justify-between px-4 sm:px-5 lg:px-8">

        {{-- Kiri --}}
        <div class="flex min-w-0 items-center gap-3 sm:gap-4">
            <button
                id="mobileMenuButton"
                type="button"
                data-sidebar-toggle
                aria-label="Buka menu"
                class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-600 transition hover:bg-brand-50 hover:text-brand-600 lg:hidden">
                <svg id="menuOpenIcon" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg id="menuCloseIcon" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>

            <img
                src="{{ asset('images/logo-brida.png') }}"
                alt="SIGAP Inovasi"
                class="h-8 w-auto object-contain sm:h-9"
                onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('hidden');">
            <span class="hidden rounded-md bg-maroon px-2.5 py-1 text-sm font-bold text-white">
                SIGAP Inovasi
            </span>

            <div class="hidden h-6 w-px bg-line sm:block"></div>

            <span class="hidden text-sm font-medium text-muted sm:block">
                Sistem Informasi SIGAP Inovasi
            </span>
        </div>

        {{-- Kanan --}}
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            <span class="hidden items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-600 sm:inline-flex">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                {{ $roleBadge }}
            </span>

            {{-- Notifikasi Kontekstual Nyata --}}
            <div class="relative">
                <button
                    type="button"
                    data-notif-toggle
                    aria-expanded="false"
                    aria-controls="topbarNotifPanel"
                    class="relative flex h-10 w-10 cursor-pointer items-center justify-center rounded-full text-muted transition hover:bg-brand-50 hover:text-brand-600"
                    title="Notifikasi"
                    aria-label="Notifikasi">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.5-1.5A2 2 0 0118 14v-3a6 6 0 00-12 0v3a2 2 0 01-.5 1.5L4 17h5m6 0a3 3 0 01-6 0" />
                    </svg>
                    @if (count($notifItems) > 0)
                        <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-maroon ring-2 ring-white" aria-hidden="true"></span>
                    @endif
                </button>
                <div id="topbarNotifPanel" class="hidden absolute right-0 z-50 mt-2 w-80 rounded-xl border border-line bg-white p-4 shadow-lg">
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">Ringkasan Tindakan</p>
                    @if (count($notifItems) > 0)
                        <ul class="mt-2.5 space-y-2">
                            @foreach ($notifItems as $notif)
                                <li>
                                    <a href="{{ $notif['url'] }}" class="block rounded-lg bg-brand-50/60 px-3 py-2 text-xs font-medium text-ink transition hover:bg-brand-100/70 hover:text-maroon">
                                        {{ $notif['text'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-sm text-muted">Semua antrian dan dokumen dalam keadaan aman.</p>
                    @endif
                </div>
            </div>

            <a
                href="{{ route($profileRoute) }}"
                class="rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                title="Profil {{ $user?->name ?? '' }}"
                aria-label="Buka Profil">
                <x-avatar :user="$user" size="md" shape="circle" />
            </a>
        </div>
    </div>
</header>
