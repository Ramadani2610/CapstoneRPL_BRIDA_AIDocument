<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIGAP Inovasi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 font-['Poppins',sans-serif] text-ink">
    <div class="flex min-h-screen">

        {{-- SISI KIRI - Hero Section --}}
        <div
            class="relative hidden flex-col justify-between overflow-hidden bg-[#7a161a] p-12 lg:flex lg:w-1/2">
            {{-- Background Kubah 99 --}}
            <img
                src="{{ asset('images/99kubah.jpg') }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center">

            {{-- Overlay Merah --}}
            <div
                class="pointer-events-none absolute inset-0"
                style="background: linear-gradient(rgba(122, 22, 26, 0.72), rgba(97, 17, 20, 0.80));"></div>

            {{-- Logo SIGAP --}}
            <div class="relative z-10 -ml-2">
                <img
                    src="{{ asset('images/logo-sigap.png') }}"
                    alt="Logo BRIDA Kota Makassar"
                    class="h-16 w-auto object-contain drop-shadow-md xl:h-20">
            </div>

            {{-- Hero Text --}}
            <div class="relative z-10 mb-16 max-w-lg">
                <h1 class="mb-5 text-3xl font-bold leading-tight text-white xl:text-4xl">
                    Verifikasi dokumen inovasi daerah yang cepat, terukur, dan transparan.
                </h1>

                <p class="text-sm font-light leading-relaxed text-white/90">
                    Satu ruang kerja bagi perangkat daerah dan verifikator BRIDA untuk menilai kelengkapan bukti inovasi, dibantu analisis AI yang tetap diputuskan oleh manusia.
                </p>
            </div>

            {{-- Footer --}}
            <div class="relative z-10 flex items-center justify-between border-t border-white/20 pt-5 text-xs text-white/70">
                <p>Badan Riset dan Inovasi Daerah Kota Makassar</p>
                <p>© 2026</p>
            </div>
        </div>

        {{-- SISI KANAN - Form Login Section --}}
        <div class="flex w-full items-center justify-center p-4 sm:p-8 md:p-12 lg:w-1/2">
            <div class="w-full max-w-md rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:rounded-none sm:border-none sm:bg-transparent sm:p-0 sm:shadow-none">

                {{-- Logo Mobile --}}
                <div class="mb-6 flex justify-center lg:hidden">
                    <img
                        src="{{ asset('images/logo-sigap.png') }}"
                        alt="Logo BRIDA Kota Makassar"
                        class="h-16 w-auto object-contain">
                </div>

                <div class="mb-8 text-center">
                    <h2 class="text-2xl font-bold text-gray-900">Masuk ke SIGAP Inovasi</h2>
                </div>

                <form
                    id="loginForm"
                    method="POST"
                    action="{{ route('login.authenticate') }}"
                    class="space-y-6">
                    @csrf

                    <input
                        type="hidden"
                        id="selectedRole"
                        name="role"
                        value="{{ old('role', 'verifikator') }}">

                    <div>
                        <label class="mb-3 block text-sm font-medium text-gray-700">
                            Silakan pilih peran Anda. Gunakan akun yang terdaftar di BRIDA Kota Makassar.
                        </label>

                        <div class="grid grid-cols-3 gap-2 sm:gap-3">
                            {{-- Inovator --}}
                            <button
                                type="button"
                                id="role-btn-inovator"
                                onclick="selectRole('inovator')"
                                class="role-card flex cursor-pointer flex-col items-center justify-center rounded-xl border border-gray-200 bg-white px-2 py-3 text-gray-500 transition-all hover:border-[#7a161a]/60 hover:text-[#7a161a]">
                                <svg class="mb-1.5 size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                                </svg>
                                <span class="text-xs">Inovator</span>
                            </button>

                            {{-- Verifikator --}}
                            <button
                                type="button"
                                id="role-btn-verifikator"
                                onclick="selectRole('verifikator')"
                                class="role-card flex cursor-pointer flex-col items-center justify-center rounded-xl border border-[#7a161a] bg-[#7a161a]/10 px-2 py-3 font-semibold text-[#7a161a] shadow-sm transition-all">
                                <svg class="mb-1.5 size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="text-xs">Verifikator</span>
                            </button>

                            {{-- Admin --}}
                            <button
                                type="button"
                                id="role-btn-admin"
                                onclick="selectRole('admin')"
                                class="role-card flex cursor-pointer flex-col items-center justify-center rounded-xl border border-gray-200 bg-white px-2 py-3 text-gray-500 transition-all hover:border-[#7a161a]/60 hover:text-[#7a161a]">
                                <svg class="mb-1.5 size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span class="text-xs">Admin</span>
                            </button>
                        </div>

                        <p id="roleDescription" class="mt-3 h-8 text-xs text-gray-500">
                            Tinjau dokumen bukti dengan bantuan rekomendasi AI dan tetapkan keputusan akhir.
                        </p>
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">
                            Email atau Username
                        </label>
                        <input
                            @error('email')
                            <p class="mt-2 text-xs text-red-600">
                        {{ $message }}
                        </p>
                        @enderror
                        id="email"
                        name="email"
                        type="text"
                        required
                        placeholder="Masukkan email atau username"
                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none transition-all hover:border-[#7a161a]/60 focus:border-[#7a161a] focus:ring-2 focus:ring-[#7a161a]/20">
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                placeholder="Masukkan kata sandi"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 pr-10 text-sm outline-none transition-all hover:border-[#7a161a]/60 focus:border-[#7a161a] focus:ring-2 focus:ring-[#7a161a]/20">
                            <button
                                type="button"
                                onclick="togglePasswordVisibility()"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 transition-colors hover:text-[#7a161a] focus:outline-none">
                                <svg id="eyeIcon" class="size-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eyeOffIcon" class="hidden size-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="group flex cursor-pointer items-center gap-2">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-[#7a161a] accent-[#7a161a] focus:ring-[#7a161a]">
                            <span class="text-sm text-gray-600 transition-colors group-hover:text-gray-900">Ingat saya</span>
                        </label>
                        <a href="#" class="text-sm font-semibold text-[#7a161a] transition-colors hover:text-[#5a1013] hover:underline">
                            Lupa Password?
                        </a>
                    </div>

                    <button
                        type="submit"
                        class="w-full cursor-pointer rounded-lg bg-[#7a161a] py-3 text-center font-semibold text-white shadow-md transition-all hover:bg-[#5a1013] hover:shadow-lg active:bg-[#400b0d]">
                        Masuk
                    </button>
                </form>

                <p class="mt-8 text-center text-xs text-gray-500">
                    Belum memiliki akun? Hubungi admin BRIDA melalui helpdesk
                    <span class="font-semibold text-gray-700">(0411) 873 110</span>.
                </p>
            </div>
        </div>
    </div>

    <script>
        const ROLE_DESCRIPTIONS = {
            inovator: 'Unggah dan ajukan dokumen bukti inovasi daerah Anda.',
            verifikator: 'Tinjau dokumen bukti dengan bantuan rekomendasi AI dan tetapkan keputusan akhir.',
            admin: 'Kelola pengguna, indikator, dan pantau seluruh proses verifikasi.'
        };

        function selectRole(role) {
            const input = document.getElementById('selectedRole');
            if (input) input.value = role;

            const desc = document.getElementById('roleDescription');
            if (desc && ROLE_DESCRIPTIONS[role]) {
                desc.textContent = ROLE_DESCRIPTIONS[role];
            }

            ['inovator', 'verifikator', 'admin'].forEach(function(r) {
                const btn = document.getElementById('role-btn-' + r);
                if (!btn) return;
                if (r === role) {
                    btn.className = 'role-card flex cursor-pointer flex-col items-center justify-center rounded-xl border border-[#7a161a] bg-[#7a161a]/10 px-2 py-3 font-semibold text-[#7a161a] shadow-sm transition-all';
                } else {
                    btn.className = 'role-card flex cursor-pointer flex-col items-center justify-center rounded-xl border border-gray-200 bg-white px-2 py-3 text-gray-500 transition-all hover:border-[#7a161a]/60 hover:text-[#7a161a]';
                }
            });
        }

        function togglePasswordVisibility() {
            const pwd = document.getElementById('password');
            const eye = document.getElementById('eyeIcon');
            const eyeOff = document.getElementById('eyeOffIcon');
            if (!pwd) return;

            if (pwd.type === 'password') {
                pwd.type = 'text';
                eye?.classList.add('hidden');
                eyeOff?.classList.remove('hidden');
            } else {
                pwd.type = 'password';
                eye?.classList.remove('hidden');
                eyeOff?.classList.add('hidden');
            }
        }

        // Memulihkan pilihan role setelah halaman login dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const selectedRole =
                document.getElementById('selectedRole')?.value || 'verifikator';

            selectRole(selectedRole);
        });
    </script>
</body>

</html>