<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'SIGAP Inovasi')</title>

    <link rel="icon" type="image/png" href="{{ asset('images/favicon-brida.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-canvas text-ink">

    <div class="flex h-screen flex-col overflow-hidden">

        {{-- Topbar --}}
        @include('layouts.topbar')

        <div class="relative flex min-h-0 flex-1 overflow-hidden">

            {{-- Mobile Sidebar Overlay --}}
            <div
                id="sidebarOverlay"
                data-sidebar-close
                class="fixed inset-0 z-30 hidden bg-black/40 lg:hidden"
            ></div>

            {{-- Sidebar --}}
            @if (auth()->user()?->role === \App\Models\User::ROLE_ADMIN)
                @include('layouts.sidebar-admin')
            @else
                @include('layouts.sidebar')
            @endif

            {{-- Content halaman --}}
            <main class="min-w-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
                <x-flash-alerts />

                @yield('content')
            </main>

        </div>

    </div>

    @auth
        <x-logout-modal />
    @endauth

</body>
</html>
