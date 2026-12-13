<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak · SIGAP Inovasi</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-brida.png') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-canvas text-ink min-h-screen flex items-center justify-center p-6">
    <main class="max-w-md w-full bg-white border border-line rounded-2xl p-8 text-center shadow-sm">
        <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 font-bold text-lg flex items-center justify-center mx-auto mb-4">
            403
        </div>
        <h1 class="text-xl font-bold text-ink">Akses Ditolak</h1>
        <p class="text-sm text-muted mt-2 leading-relaxed">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}
        </p>
        <div class="mt-6 flex items-center justify-center gap-3">
            <a href="{{ url('/') }}" class="px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium transition">
                Kembali ke Beranda
            </a>
        </div>
    </main>
</body>
</html>
