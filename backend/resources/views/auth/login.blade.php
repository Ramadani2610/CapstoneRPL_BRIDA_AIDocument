<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#7a161a">

    <title>Masuk - SIGAP Inovasi</title>

    <link rel="icon" type="image/png" href="{{ asset('images/favicon-brida.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-50 font-sans text-gray-900">
    <main class="flex min-h-screen">
        <section
            class="relative hidden min-h-screen w-1/2 flex-col justify-between overflow-hidden bg-cover bg-center p-12 lg:flex"
            style="background-image: linear-gradient(rgba(122, 22, 26, 0.72), rgba(97, 17, 20, 0.80)), url('{{ asset('images/99kubah.jpg') }}')"
            aria-label="Informasi SIGAP Inovasi"
        >
            <div class="relative z-10 -ml-2">
                <img
                    src="{{ asset('images/logo-brida.png') }}"
                    alt="Logo BRIDA Kota Makassar"
                    class="h-16 w-auto object-contain drop-shadow-md xl:h-20"
                >
            </div>

            <div class="relative z-10 mb-16 max-w-lg">
                <h1 class="text-3xl font-bold leading-tight text-white xl:text-4xl">
                    Verifikasi dokumen inovasi daerah yang cepat, terukur, dan transparan.
                </h1>
                <p class="mt-5 text-sm leading-relaxed text-white/90">
                    Satu ruang kerja bagi perangkat daerah dan verifikator BRIDA untuk menilai kelengkapan bukti inovasi, dibantu analisis AI yang tetap diputuskan oleh manusia.
                </p>
            </div>

            <footer class="relative z-10 flex items-center justify-between border-t border-white/20 pt-5 text-xs text-white/70">
                <p>Badan Riset dan Inovasi Daerah Kota Makassar</p>
                <p>&copy; {{ now()->year }}</p>
            </footer>
        </section>

        <section class="flex w-full items-center justify-center p-4 sm:p-8 md:p-12 lg:w-1/2">
            <div class="w-full max-w-md rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:border-0 sm:bg-transparent sm:p-0 sm:shadow-none">
                <div class="mb-6 flex justify-center lg:hidden">
                    <img
                        src="{{ asset('images/logo-brida.png') }}"
                        alt="Logo BRIDA Kota Makassar"
                        class="h-16 w-auto object-contain"
                    >
                </div>

                <div class="mb-8 text-center">
                    <h2 class="text-2xl font-bold text-gray-900">Masuk ke SIGAP Inovasi</h2>
                </div>

                @if (session('success'))
                    <div
                        class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800"
                        role="status"
                    >
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div
                        id="login-error"
                        class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                        role="alert"
                    >
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="role" id="role-input" value="{{ old('role', '') }}">

                    <fieldset>
                        <legend class="mb-3 block text-sm font-medium text-gray-700">
                            Pilih peran Anda (opsional) atau langsung masuk menggunakan akun terdaftar.
                        </legend>

                        <div class="grid grid-cols-3 gap-2 sm:gap-3" role="group" aria-label="Pilihan peran">
                            @php $oldRole = old('role', ''); @endphp
                            <button
                                type="button"
                                data-role="inovator"
                                aria-pressed="{{ $oldRole === 'inovator' ? 'true' : 'false' }}"
                                class="role-option flex cursor-pointer flex-col items-center justify-center rounded-xl border px-2 py-3 transition-all {{ $oldRole === 'inovator' ? 'border-[#7a161a] bg-[#7a161a]/10 font-semibold text-[#7a161a] shadow-sm' : 'border-gray-200 bg-white text-gray-500 hover:border-[#7a161a]/60 hover:text-[#7a161a]' }}"
                            >
                                <svg class="mb-1.5 h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M9.5 14.5a5 5 0 1 1 5-5c0 1.8-.9 3.1-2.2 4.1-.8.6-1.3 1.3-1.3 2.4h-3c0-1.1-.5-1.8-1.3-2.4A4.9 4.9 0 0 1 9.5 14.5Z"/>
                                    <path d="M8.5 19h5M9 22h4M12 2v1M4.9 4.9 6 6M2 12h1M19.1 4.9 18 6M21 12h-1"/>
                                </svg>
                                <span class="text-xs">Inovator</span>
                            </button>

                            <button
                                type="button"
                                data-role="verifikator"
                                aria-pressed="{{ $oldRole === 'verifikator' ? 'true' : 'false' }}"
                                class="role-option flex cursor-pointer flex-col items-center justify-center rounded-xl border px-2 py-3 transition-all {{ $oldRole === 'verifikator' ? 'border-[#7a161a] bg-[#7a161a]/10 font-semibold text-[#7a161a] shadow-sm' : 'border-gray-200 bg-white text-gray-500 hover:border-[#7a161a]/60 hover:text-[#7a161a]' }}"
                            >
                                <svg class="mb-1.5 h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M9 11.5 11 13l4-4"/>
                                    <path d="M20 12a8 8 0 1 1-3.1-6.3"/>
                                    <path d="M20 4v5h-5"/>
                                </svg>
                                <span class="text-xs">Verifikator</span>
                            </button>

                            <button
                                type="button"
                                data-role="admin"
                                aria-pressed="{{ $oldRole === 'admin' ? 'true' : 'false' }}"
                                class="role-option flex cursor-pointer flex-col items-center justify-center rounded-xl border px-2 py-3 transition-all {{ $oldRole === 'admin' ? 'border-[#7a161a] bg-[#7a161a]/10 font-semibold text-[#7a161a] shadow-sm' : 'border-gray-200 bg-white text-gray-500 hover:border-[#7a161a]/60 hover:text-[#7a161a]' }}"
                            >
                                <svg class="mb-1.5 h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <circle cx="12" cy="8" r="3"/>
                                    <path d="M5 20a7 7 0 0 1 14 0M19 11a3 3 0 1 1 0 6"/>
                                    <path d="M21 20a5 5 0 0 0-3.2-4.7"/>
                                </svg>
                                <span class="text-xs">Admin</span>
                            </button>
                        </div>

                        <p id="role-description" class="mt-3 min-h-8 text-xs text-gray-500">
                            Peran akan otomatis terdeteksi sesuai akun Anda jika tidak dipilih.
                        </p>
                    </fieldset>

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">Email atau Username</label>
                        <input
                            id="email"
                            name="email"
                            type="text"
                            value="{{ old('email') }}"
                            placeholder="Masukkan email atau username"
                            required
                            autofocus
                            autocomplete="username"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            @if ($errors->any()) aria-describedby="login-error" aria-invalid="true" @endif
                            class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none transition-all hover:border-[#7a161a]/60 focus:border-[#7a161a] focus:ring-2 focus:ring-[#7a161a]/20"
                        >
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">Kata Sandi</label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan kata sandi"
                                required
                                autocomplete="current-password"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 pr-11 text-sm outline-none transition-all hover:border-[#7a161a]/60 focus:border-[#7a161a] focus:ring-2 focus:ring-[#7a161a]/20"
                            >
                            <button
                                type="button"
                                id="toggle-password"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 transition-colors hover:text-[#7a161a] focus:outline-none focus:ring-2 focus:ring-[#7a161a]/30"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                            >
                                <svg id="eye-open" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                                <svg id="eye-closed" class="hidden h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3 3.8M6.2 6.2C3.5 8.2 2 12 2 12s3.5 7 10 7c1.1 0 2.1-.2 3-.5"/>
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
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 accent-[#7a161a] focus:ring-[#7a161a]"
                            >
                            <span class="text-sm text-gray-600 transition-colors group-hover:text-gray-900">Ingat saya</span>
                        </label>
                        <a href="#helpdesk" class="text-sm font-semibold text-[#7a161a] transition-colors hover:text-[#5a1013] hover:underline">
                            Lupa Password?
                        </a>
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-lg bg-[#7a161a] py-3 text-center font-semibold text-white shadow-md transition-all hover:bg-[#5a1013] hover:shadow-lg active:bg-[#400b0d] focus:outline-none focus:ring-2 focus:ring-[#7a161a] focus:ring-offset-2"
                    >
                        Masuk
                    </button>
                </form>

                <p id="helpdesk" class="mt-8 text-center text-xs text-gray-500">
                    Belum memiliki akun? Hubungi admin BRIDA melalui helpdesk
                    <span class="font-semibold text-gray-700">(0411) 873 110</span>.
                </p>
            </div>
        </section>
    </main>

    <script>
        const roleDescriptions = {
            inovator: 'Unggah dan ajukan dokumen bukti inovasi daerah Anda.',
            verifikator: 'Tinjau dokumen bukti dengan bantuan rekomendasi AI dan tetapkan keputusan akhir.',
            admin: 'Kelola pengguna, indikator, dan pantau seluruh proses verifikasi.',
        };

        const roleInput = document.getElementById('role-input');

        function activateRoleButton(button) {
            document.querySelectorAll('.role-option').forEach((option) => {
                option.classList.remove('border-[#7a161a]', 'bg-[#7a161a]/10', 'font-semibold', 'text-[#7a161a]', 'shadow-sm');
                option.classList.add('border-gray-200', 'bg-white', 'text-gray-500');
                option.setAttribute('aria-pressed', 'false');
            });

            button.classList.remove('border-gray-200', 'bg-white', 'text-gray-500');
            button.classList.add('border-[#7a161a]', 'bg-[#7a161a]/10', 'font-semibold', 'text-[#7a161a]', 'shadow-sm');
            button.setAttribute('aria-pressed', 'true');
            document.getElementById('role-description').textContent = roleDescriptions[button.dataset.role];
            if (roleInput) {
                roleInput.value = button.dataset.role;
            }
        }

        if (roleInput && roleInput.value) {
            const initialButton = document.querySelector(`.role-option[data-role="${roleInput.value}"]`);
            if (initialButton) {
                activateRoleButton(initialButton);
            }
        }

        document.querySelectorAll('.role-option').forEach((button) => {
            button.addEventListener('click', () => activateRoleButton(button));
        });

        document.getElementById('toggle-password').addEventListener('click', () => {
            const password = document.getElementById('password');
            const visible = password.type === 'text';
            password.type = visible ? 'password' : 'text';
            document.getElementById('eye-open').classList.toggle('hidden', !visible);
            document.getElementById('eye-closed').classList.toggle('hidden', visible);
            document.getElementById('toggle-password').setAttribute('aria-pressed', String(!visible));
            document.getElementById('toggle-password').setAttribute('aria-label', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        });
    </script>
</body>
</html>
