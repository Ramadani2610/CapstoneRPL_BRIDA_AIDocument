@php
$isInovator = request()->is('inovator*');
$userName = auth()->user()->name ?? ($isInovator ? 'Andi Pratama' : 'Nurul Hidayah');
$userRoleSub = auth()->user()->instansi ?? ($isInovator ? 'Inovator · BRIDA Kota Makassar' : 'Verifikator');
$words = preg_split('/\s+/', trim($userName));
$initials = count($words) >= 2
? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
: strtoupper(substr($words[0] ?? 'U', 0, 2));
@endphp

<aside
    id="sidebar"
    class="fixed left-0 top-16 bottom-0 z-40 w-64 -translate-x-full border-r border-gray-200 bg-white shadow-xl transition-transform duration-300 ease-in-out lg:static lg:z-auto lg:h-full lg:translate-x-0 lg:shadow-none">
    <div class="flex h-full flex-col">

        {{-- Logo Mobile --}}
        <div class="flex h-20 shrink-0 items-center justify-center border-b border-gray-200 px-6 lg:hidden">
            <img
                src="{{ asset('images/logo-brida.png') }}"
                alt="Logo BRIDA"
                class="h-10 w-auto object-contain"
                onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('hidden');">
            <span class="hidden rounded-md bg-[#7a161a] px-3 py-1.5 text-sm font-bold text-white">
                SIGAP Inovasi
            </span>
        </div>

        {{-- Menu --}}
        <nav class="flex-1 overflow-y-auto p-4 pt-6">
            @if ($isInovator)
            <p class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                Inovator
            </p>

            <div class="space-y-1">
                {{-- Dashboard --}}
                <a
                    href="{{ route('inovator.dashboard') }}"
                    class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('inovator/dashboard')
                                ? 'bg-[#7a161a] text-white'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-[#7a161a]' }}">
                    <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                        <rect x="14" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                        <rect x="3" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                        <rect x="14" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                {{-- Pengajuan Baru --}}
                <a
                    href="{{ route('inovator.pengajuan.baru') }}"
                    class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('inovator/pengajuan/baru*')
                                ? 'bg-[#7a161a] text-white'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-[#7a161a]' }}">
                    <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3v6h6M12 11v6M9 14h6" />
                    </svg>
                    <span>Pengajuan Baru</span>
                </a>

                {{-- Riwayat Status --}}
                <a
                    href="{{ route('inovator.riwayat') }}"
                    class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition
                            {{ request()->is('inovator/riwayat*')
                                ? 'bg-[#7a161a] text-white'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-[#7a161a]' }}">
                    <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                {{-- Dashboard --}}
                <a
                    href="{{ route('verifikator.dashboard') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                            {{ request()->is('verifikator/dashboard')
                                ? 'bg-[#7a161a] text-white'
                                : 'text-slate-600 hover:bg-[#FDF2F2] hover:text-[#7a161a]' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                        <rect x="14" y="3" width="7" height="7" rx="1" stroke-width="1.8" />
                        <rect x="3" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                        <rect x="14" y="14" width="7" height="7" rx="1" stroke-width="1.8" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                {{-- Antrian Review --}}
                <a
                    href="{{ route('verifikator.antrian-review') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                            {{ request()->is('verifikator/antrian-review')
                                ? 'bg-[#7a161a] text-white'
                                : 'text-slate-600 hover:bg-[#FDF2F2] hover:text-[#7a161a]' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5h6m-7 0a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2m-6 5l2 2 4-4" />
                    </svg>
                    <span>Antrian Review</span>
                </a>

                {{-- Riwayat Audit --}}
                <a
                    href="{{ route('verifikator.riwayat-audit') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                            {{ request()->is('verifikator/riwayat-audit')
                                ? 'bg-[#7a161a] text-white'
                                : 'text-slate-600 hover:bg-[#FDF2F2] hover:text-[#7a161a]' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                        <path d="M12 7v5l3 2" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>Riwayat Audit</span>
                </a>
            </div>
            @endif

        </nav>

        {{-- Profile + Logout --}}
        <div class="border-t border-slate-200 bg-gray-50 p-4">
            <div class="mb-3 flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#7a161a] text-sm font-bold text-white shadow-sm">
                    {{ $initials }}
                </div>

                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold text-gray-900">
                        {{ $userName }}
                    </p>
                    <p class="truncate text-xs text-slate-500">
                        {{ $userRoleSub }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                onclick="showLogoutModal()"
                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-[#7a161a] bg-white px-3 py-2 text-sm font-medium text-[#7a161a] shadow-sm transition hover:bg-[#7a161a] hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12H3m0 0l4-4m-4 4l4 4" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 4h4a2 2 0 012 2v12a2 2 0 01-2 2h-4" />
                </svg>
                <span>Keluar</span>
            </button>
        </div>
    </div>
</aside>

{{-- Logout Modal --}}
<div
    id="logoutModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 px-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <h2 class="text-lg font-semibold text-slate-900">
            Konfirmasi Keluar
        </h2>

        <p class="mt-2 text-sm leading-6 text-slate-600">
            Apakah Anda yakin ingin keluar dari sesi aplikasi SIGAP Inovasi?
        </p>

        <div class="mt-6 flex justify-end gap-3">
            <button
                type="button"
                onclick="hideLogoutModal()"
                class="cursor-pointer rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Batal
            </button>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button
                    type="submit"
                    class="inline-flex items-center rounded-lg bg-[#7a161a] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#5a1013]">
                    Ya, Keluar
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function showLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function hideLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>