@extends('layouts.app')

@php
    $roleLabel = match ($user->role) {
        'admin' => 'Admin',
        'verifikator' => 'Verifikator',
        default => 'Inovator',
    };
    $profileRoutePrefix = match ($user->role) {
        'admin' => 'admin',
        'verifikator' => 'verifikator',
        default => 'inovator',
    };
    $dashboardRoute = match ($user->role) {
        'admin' => 'admin.dashboard',
        'verifikator' => 'verifikator.dashboard',
        default => 'inovator.dashboard',
    };
    $profileErrors = $errors->default ?? $errors;
    $hasProfileErrors = $profileErrors->any();
@endphp

@section('title', 'Profil ' . $roleLabel . ' — SIGAP Inovasi')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route($dashboardRoute) }}" class="hover:text-maroon">Dashboard</a>
        <span>/</span>
        <span class="font-medium text-ink" aria-current="page">Profil {{ $roleLabel }}</span>
    </nav>

    {{-- Header Profil --}}
    <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
        <div class="bg-gradient-to-r from-brand-700 to-brand-500 px-6 py-7 text-white sm:px-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="relative shrink-0">
                        <x-avatar :user="$user" size="lg" shape="circle" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-2xl font-bold">{{ $user->name }}</h1>
                        <p class="mt-0.5 text-sm text-brand-100">{{ $user->email }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold text-white ring-1 ring-white/25">
                                {{ $roleLabel }}
                            </span>
                            @if ($user->instansi)
                                <span class="inline-flex rounded-full bg-white/10 px-3 py-0.5 text-xs text-brand-50">
                                    {{ $user->instansi }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    data-dialog-open="editProfileModal"
                    class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-maroon shadow-sm transition hover:bg-brand-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.536L16.732 3.732z" />
                    </svg>
                    Edit Profil
                </button>
            </div>
        </div>

        {{-- Detail Informasi Akun --}}
        <dl class="grid grid-cols-1 gap-5 px-6 py-6 sm:grid-cols-2 lg:grid-cols-3 sm:px-8">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Nama Lengkap</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Email</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Username</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $user->username ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Perangkat Daerah / Instansi</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $user->instansi ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Jabatan</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $user->jabatan ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">NIP</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $user->nip ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Nomor Telepon</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $user->phone ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Status Akun</dt>
                <dd class="mt-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $user->aktif ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Login Terakhir</dt>
                <dd class="mt-1 text-sm text-ink">{{ $user->login_terakhir?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
            </div>
        </dl>
    </section>

    {{-- Keamanan Akun: Ubah Kata Sandi --}}
    <section class="rounded-2xl border border-line bg-white p-6 shadow-sm sm:p-8">
        <div class="max-w-xl">
            <h2 class="text-base font-bold text-ink">Keamanan Akun — Ubah Kata Sandi</h2>
            <p class="mt-1 text-sm text-muted">
                Gunakan minimal 8 karakter. Setelah kata sandi diperbarui, token API lama otomatis dicabut.
            </p>

            @if ($errors->passwordUpdate->any())
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->passwordUpdate->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route($profileRoutePrefix . '.profile.password') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium text-ink">Kata Sandi Saat Ini</label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                    >
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="new_password" class="mb-1 block text-sm font-medium text-ink">Kata Sandi Baru</label>
                        <input
                            id="new_password"
                            name="password"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                        >
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1 block text-sm font-medium text-ink">Konfirmasi Kata Sandi Baru</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="w-full rounded-lg border border-line bg-white px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                        >
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-maroon-hover">
                        Simpan Kata Sandi Baru
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>

{{-- Native <dialog>: Edit Profil --}}
<dialog
    id="editProfileModal"
    closedby="any"
    data-has-errors="{{ $hasProfileErrors ? '1' : '0' }}"
    aria-labelledby="editProfileTitle"
    class="m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-line bg-white p-0 shadow-2xl"
>
    <div class="flex items-start justify-between gap-3 border-b border-line px-6 py-4">
        <div>
            <h2 id="editProfileTitle" class="text-lg font-bold text-ink">Edit Profil {{ $roleLabel }}</h2>
            <p class="mt-0.5 text-xs text-muted">Perbarui informasi identitas dan foto profil akun Anda.</p>
        </div>
        <button type="button" data-dialog-close="editProfileModal" class="cursor-pointer rounded-lg px-2 py-1 text-muted hover:bg-canvas hover:text-ink" aria-label="Tutup">✕</button>
    </div>

    <form
        id="profileForm"
        method="POST"
        action="{{ route($profileRoutePrefix . '.profile.update') }}"
        enctype="multipart/form-data"
        class="space-y-4 px-6 py-5"
    >
        @csrf
        @method('PUT')

        @if ($hasProfileErrors)
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($profileErrors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="profile_name" class="mb-1 block text-sm font-medium text-ink">Nama Lengkap <span class="text-rose-600">*</span></label>
                <input id="profile_name" name="name" type="text" required value="{{ old('name', $user->name) }}" autocomplete="name" class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label for="profile_email" class="mb-1 block text-sm font-medium text-ink">Email <span class="text-rose-600">*</span></label>
                <input id="profile_email" name="email" type="email" required value="{{ old('email', $user->email) }}" autocomplete="email" class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="profile_jabatan" class="mb-1 block text-sm font-medium text-ink">Jabatan</label>
                <input id="profile_jabatan" name="jabatan" type="text" value="{{ old('jabatan', $user->jabatan) }}" class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label for="profile_nip" class="mb-1 block text-sm font-medium text-ink">NIP</label>
                <input id="profile_nip" name="nip" type="text" value="{{ old('nip', $user->nip) }}" class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="profile_phone" class="mb-1 block text-sm font-medium text-ink">Nomor Telepon</label>
                <input id="profile_phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label for="profile_photo" class="mb-1 block text-sm font-medium text-ink">Foto Profil (JPG/PNG/WebP, maks. 2MB)</label>
                <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-muted file:mr-2 file:cursor-pointer file:rounded-lg file:border-0 file:bg-canvas file:px-3 file:py-2 file:font-medium file:text-ink">
            </div>
        </div>

        <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-line bg-canvas/60 px-6 py-4">
            <button type="button" data-dialog-close="editProfileModal" class="cursor-pointer rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">
                Batal
            </button>
            <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-hover">
                Simpan Perubahan
            </button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('editProfileModal');
    if (modal?.dataset.hasErrors === '1') {
        modal.showModal();
    }
});
</script>
@endsection
