@extends('layouts.app')

@php
$profileRoutePrefix = request()->routeIs('admin.*')
    ? 'admin'
    : (request()->routeIs('verifikator.*')
        ? 'verifikator'
        : 'inovator');

$roleLabel = ucfirst($profileRoutePrefix);
@endphp

@section('title', "Profil {$roleLabel} — SIGAP Inovasi")

@php

$nama = $user->name ?? '';
$email = $user->email ?? '';
$phone = $user->phone ?? '';
$jabatan = $user->jabatan ?? '';
$nip = $user->nip ?? '';

$photoUrl = $user->profile_photo_path
    ? asset('storage/' . $user->profile_photo_path)
    : null;

$words = preg_split('/\s+/', trim($nama));

$initials = count($words) >= 2
? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
: strtoupper(substr($words[0] ?? 'U', 0, 2));

$joinedAt = $user->created_at
? $user->created_at->format('d M Y')
: '-';

$emailVerified = !empty($user->email_verified_at);

$valueClass = 'rounded-lg bg-canvas px-4 py-3 text-sm text-ink min-h-11 break-words';
@endphp

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div>
        <div class="flex items-center gap-1.5 text-xs text-muted">
            <svg class="size-3.5" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="1.8"
                    d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
            </svg>
            <span>›</span>
            <span>Profil</span>
        </div>

        <h1 class="mt-2 text-2xl font-bold text-ink">
            Profil Pengguna
        </h1>

        <p class="mt-1 text-sm text-muted">
            Kelola informasi akun dan data pribadi Anda.
        </p>
    </div>

    {{-- Notifikasi Sukses --}}
    @if (session('success'))
    <div class="flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        <svg class="size-5 shrink-0" fill="none" stroke="currentColor"
            viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Error Validasi --}}
    @if ($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="font-semibold">Periksa kembali data Anda.</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Layout Profil --}}
    <div class="grid gap-6 lg:grid-cols-3">

        {{-- ================================= --}}
        {{-- KOLOM KIRI: KARTU PROFIL --}}
        {{-- ================================= --}}

        <div class="overflow-hidden rounded-xl border border-line bg-white shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)]">

            {{-- Header Maroon --}}
            <div class="relative h-32 overflow-hidden bg-gradient-to-br from-[#7a161a] via-[#861c21] to-[#5a1013]">
                <div class="absolute -right-8 -top-10 size-40 rounded-full border border-white/10"></div>
                <div class="absolute -right-2 top-8 size-24 rounded-full border border-white/10"></div>
                <div class="absolute bottom-0 left-0 h-1 w-full bg-white/10"></div>
            </div>

            <div class="px-5 pb-6">

                {{-- Foto Profil --}}
                <div class="-mt-14 flex justify-center">
                    <div class="relative flex size-28 items-center justify-center overflow-hidden rounded-full border-4 border-white bg-[#7a161a] shadow-md">

                        <img
                            id="profileAvatarImage"
                            src="{{ $photoUrl ?? '' }}"
                            alt="Foto Profil"
                            class="{{ $photoUrl ? '' : 'hidden' }} h-full w-full object-cover">

                        <span
                            id="profileAvatarInitials"
                            class="{{ $photoUrl ? 'hidden' : 'flex' }} absolute inset-0 items-center justify-center text-2xl font-bold text-white">
                            {{ $initials }}
                        </span>

                    </div>
                </div>

                {{-- Nama Pengguna --}}
                <div class="mt-4 text-center">
                    <h2 class="text-xl font-bold text-ink">
                        {{ $nama }}
                    </h2>

                    <p class="mt-1 text-sm text-muted">
                        {{ $roleLabel }}
                    </p>

                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2">

                        <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-600">
                            <svg class="size-3.5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            ID: {{ $user->id }}
                        </span>

                        @if ($emailVerified)
                        <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1.5 text-xs font-medium text-green-700">
                            <svg class="size-3.5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Terverifikasi
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700">
                            Belum Terverifikasi
                        </span>
                        @endif

                    </div>
                </div>

                {{-- Informasi Singkat --}}
                <div class="mt-6 border-t border-line pt-6">

                    <div class="space-y-5">

                        <div class="flex items-start gap-3">
                            <svg class="mt-0.5 size-5 shrink-0 text-muted"
                                fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="17" rx="2"
                                    stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8"
                                    d="M16 2v4M8 2v4M3 10h18" />
                            </svg>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted">
                                    Bergabung Sejak
                                </p>
                                <p class="mt-1 text-sm font-semibold text-ink">
                                    {{ $joinedAt }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <svg class="mt-0.5 size-5 shrink-0 text-muted"
                                fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M12 3l8 4v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V7l8-4z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8" d="M9 12l2 2 4-4" />
                            </svg>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted">
                                    Status Email
                                </p>
                                <p class="mt-1 text-sm font-semibold {{ $emailVerified ? 'text-green-700' : 'text-amber-700' }}">
                                    {{ $emailVerified ? 'Terverifikasi' : 'Belum Terverifikasi' }}
                                </p>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Tombol Ganti Foto --}}
                <button
                    type="button"
                    onclick="openEditProfile(true)"
                    class="mt-6 flex w-full items-center justify-center gap-2 rounded-lg border border-brand-600 bg-white px-4 py-2.5 text-sm font-medium text-brand-600 transition hover:bg-brand-50">
                    <svg class="size-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="1.8"
                            d="M4 7h3l2-2h6l2 2h3a2 2 0 012 2v9a2 2 0 01-2 2H4a2 2 0 01-2-2V9a2 2 0 012-2z" />
                        <circle cx="12" cy="13" r="3" stroke-width="1.8" />
                    </svg>
                    Ganti Foto Profil
                </button>

            </div>
        </div>


        {{-- ================================= --}}
        {{-- KOLOM KANAN --}}
        {{-- ================================= --}}

        <div class="space-y-6 lg:col-span-2">

            {{-- INFORMASI PRIBADI --}}
            <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)] sm:p-6">

                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-5">

                    <div>
                        <h2 class="text-lg font-bold text-ink">
                            Informasi Pribadi
                        </h2>

                        <p class="mt-1 text-sm text-muted">
                            Data diri dan informasi kontak Anda.
                        </p>
                    </div>

                    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-600">
                       {{ $roleLabel }}
                    </span>

                </div>

                {{-- Data Pribadi --}}
                <div class="mt-6 grid gap-5 sm:grid-cols-2">

                    {{-- Nama --}}
                    <div>
                        <label class="mb-2 flex items-center gap-2 text-sm font-semibold text-ink">
                            <svg class="size-4 text-muted" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="4" stroke-width="1.8" />
                                <path stroke-width="1.8" stroke-linecap="round"
                                    d="M4 21a8 8 0 0116 0" />
                            </svg>
                            Nama Lengkap
                        </label>

                        <div class="{{ $valueClass }}">
                            {{ $nama ?: 'Belum diisi' }}
                        </div>
                    </div>

                    {{-- Email --}}
                    <div>
                        <label class="mb-2 flex items-center gap-2 text-sm font-semibold text-ink">
                            <svg class="size-4 text-muted" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <rect x="3" y="5" width="18" height="14" rx="2"
                                    stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8" d="M3 7l9 6 9-6" />
                            </svg>
                            Email Instansi
                        </label>

                        <div class="{{ $valueClass }}">
                            {{ $email ?: 'Belum diisi' }}
                        </div>
                    </div>

                    {{-- Nomor Telepon --}}
                    <div>
                        <label class="mb-2 flex items-center gap-2 text-sm font-semibold text-ink">
                            <svg class="size-4 text-muted" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M5 3h4l2 5-3 2a16 16 0 006 6l2-3 5 2v4a2 2 0 01-2 2A16 16 0 013 5a2 2 0 012-2z" />
                            </svg>
                            Nomor Telepon
                        </label>

                        <div class="{{ $valueClass }}">
                            {{ $phone ?: 'Belum diisi' }}
                        </div>
                    </div>

                    {{-- NIP --}}
                    <div>
                        <label class="mb-2 flex items-center gap-2 text-sm font-semibold text-ink">
                            <svg class="size-4 text-muted" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="16" rx="2"
                                    stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8"
                                    d="M7 9h4M7 13h10M7 17h7" />
                            </svg>
                            NIP Pegawai
                        </label>

                        <div class="{{ $valueClass }}">
                            {{ $nip ?: 'Belum diisi' }}
                        </div>
                    </div>

                    {{-- Jabatan --}}
                    <div class="sm:col-span-2">
                        <label class="mb-2 flex items-center gap-2 text-sm font-semibold text-ink">
                            <svg class="size-4 text-muted" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <rect x="3" y="7" width="18" height="14" rx="2"
                                    stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8" d="M9 7V4h6v3M3 12h18M10 12v2h4v-2" />
                            </svg>
                            Jabatan
                        </label>

                        <div class="{{ $valueClass }}">
                            {{ $jabatan ?: 'Belum diisi' }}
                        </div>
                    </div>

                </div>

                {{-- Tombol Edit --}}
                <div class="mt-6 flex justify-end border-t border-line pt-5">

                    <button
                        type="button"
                        onclick="openEditProfile()"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 hover:shadow-md">
                        <svg class="size-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M15 5l4 4M4 20l4-.8L19 8a2.1 2.1 0 00-3-3L5 16l-1 4z" />
                        </svg>
                        Edit Profil
                    </button>

                </div>

            </div>


            {{-- INFORMASI AKUN --}}
            <div class="rounded-xl border border-line bg-white p-5 shadow-[0px_6px_20px_-8px_rgba(60,20,20,0.08)] sm:p-6">

                <div class="border-b border-line pb-5">
                    <h2 class="text-lg font-bold text-ink">
                        Informasi Akun
                    </h2>

                    <p class="mt-1 text-sm text-muted">
                        Informasi identitas dan status akun SIGAP Inovasi Anda.
                    </p>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">

                    <div>
                        <p class="text-xs font-medium text-muted">
                            ID Pengguna
                        </p>
                        <p class="mt-1 text-sm font-semibold text-ink">
                            {{ $user->id }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-muted">
                            Peran Pengguna
                        </p>
                        <p class="mt-1 text-sm font-semibold text-ink">
                            {{ $roleLabel }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-muted">
                            Tanggal Bergabung
                        </p>
                        <p class="mt-1 text-sm font-semibold text-ink">
                            {{ $joinedAt }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-muted">
                            Status Verifikasi Email
                        </p>
                        <p class="mt-1 text-sm font-semibold {{ $emailVerified ? 'text-green-700' : 'text-amber-700' }}">
                            {{ $emailVerified ? 'Terverifikasi' : 'Belum Terverifikasi' }}
                        </p>
                    </div>

                </div>

            </div>

        </div>
    </div>
</div>


{{-- ================================================= --}}
{{-- MODAL EDIT PROFIL --}}
{{-- ================================================= --}}

<div
    id="editProfileModal"
    data-has-errors="{{ $errors->any() ? '1' : '0' }}"
    class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
    role="dialog"
    aria-modal="true"
    aria-labelledby="editProfileTitle">
    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">

        {{-- Modal Header --}}
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line bg-white px-5 py-4 sm:px-6">

            <div>
                <h2 id="editProfileTitle" class="text-lg font-bold text-ink">
                    Edit Profil
                </h2>

                <p class="mt-1 text-xs text-muted">
                    Perbarui informasi pribadi dan foto profil Anda.
                </p>
            </div>

            <button
                type="button"
                onclick="showCancelConfirm()"
                aria-label="Tutup"
                class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-brand-600">
                <svg class="size-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>

        </div>


        {{-- Form Edit --}}
        <form
            id="profileForm"
            action="{{ route($profileRoutePrefix . '.profile.update') }}"
            method="POST"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="space-y-6 p-5 sm:p-6">

                {{-- Foto Profil --}}
                <div class="rounded-xl border border-line bg-canvas p-4">

                    <h3 class="text-sm font-semibold text-ink">
                        Foto Profil
                    </h3>

                    <div class="mt-4 flex flex-wrap items-center gap-4">

                        <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-brand-600 shadow-sm">

                            <img
                                id="editAvatarImage"
                                src="{{ $photoUrl ?? '' }}"
                                alt="Preview Foto Profil"
                                class="{{ $photoUrl ? '' : 'hidden' }} h-full w-full object-cover">

                            <span
                                id="editAvatarInitials"
                                class="{{ $photoUrl ? 'hidden' : 'flex' }} items-center justify-center text-xl font-bold text-white">
                                {{ $initials }}
                            </span>

                        </div>

                        <div class="flex-1">

                            <label
                                for="profile_photo"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-brand-600 bg-white px-4 py-2 text-sm font-medium text-brand-600 transition hover:bg-brand-50">
                                <svg class="size-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M12 16V4m-4 4l4-4 4 4M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" />
                                </svg>
                                Pilih Foto
                            </label>

                            <input
                                id="profile_photo"
                                name="profile_photo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only">

                            <p id="photoFileName" class="mt-2 text-xs text-muted">
                                JPG, PNG, atau WEBP. Maksimal 2 MB.
                            </p>

                            @error('profile_photo')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror

                        </div>
                    </div>
                </div>


                {{-- Informasi Pribadi --}}
                <div>

                    <h3 class="mb-4 text-sm font-semibold text-ink">
                        Informasi Pribadi
                    </h3>

                    <div class="grid gap-4 sm:grid-cols-2">

                        {{-- Nama --}}
                        <div>
                            <label for="edit_name" class="mb-1.5 block text-sm font-medium text-ink">
                                Nama Lengkap <span class="text-red-600">*</span>
                            </label>

                            <input
                                id="edit_name"
                                name="name"
                                type="text"
                                required
                                maxlength="255"
                                value="{{ old('name', $nama) }}"
                                class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10"
                                placeholder="Masukkan nama lengkap">

                            @error('name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>


                        {{-- Email --}}
                        <div>
                            <label for="edit_email" class="mb-1.5 block text-sm font-medium text-ink">
                                Email Instansi <span class="text-red-600">*</span>
                            </label>

                            <input
                                id="edit_email"
                                name="email"
                                type="email"
                                required
                                maxlength="255"
                                value="{{ old('email', $email) }}"
                                class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10"
                                placeholder="nama@instansi.go.id">

                            @error('email')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>


                        {{-- Telepon --}}
                        <div>
                            <label for="edit_phone" class="mb-1.5 block text-sm font-medium text-ink">
                                Nomor Telepon
                            </label>

                            <input
                                id="edit_phone"
                                name="phone"
                                type="tel"
                                maxlength="30"
                                value="{{ old('phone', $phone) }}"
                                class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10"
                                placeholder="Contoh: 081234567890">

                            @error('phone')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>


                        {{-- NIP --}}
                        <div>
                            <label for="edit_nip" class="mb-1.5 block text-sm font-medium text-ink">
                                NIP Pegawai
                            </label>

                            <input
                                id="edit_nip"
                                name="nip"
                                type="text"
                                maxlength="40"
                                value="{{ old('nip', $nip) }}"
                                class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10"
                                placeholder="Masukkan NIP pegawai">

                            @error('nip')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>


                        {{-- Jabatan --}}
                        <div class="sm:col-span-2">
                            <label for="edit_jabatan" class="mb-1.5 block text-sm font-medium text-ink">
                                Jabatan
                            </label>

                            <input
                                id="edit_jabatan"
                                name="jabatan"
                                type="text"
                                maxlength="150"
                                value="{{ old('jabatan', $jabatan) }}"
                                class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10"
                                placeholder="Masukkan jabatan Anda">

                            @error('jabatan')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

            </div>


            {{-- Modal Footer --}}
            <div class="sticky bottom-0 flex flex-wrap justify-end gap-3 border-t border-line bg-white px-5 py-4 sm:px-6">

                <button
                    type="button"
                    onclick="showCancelConfirm()"
                    class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-ink transition hover:bg-canvas">
                    Batal
                </button>

                <button
                    type="button"
                    onclick="showSaveConfirm()"
                    class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">
                    <svg class="size-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>
</div>


{{-- ================================================= --}}
{{-- POPUP KONFIRMASI SIMPAN --}}
{{-- ================================================= --}}

<div
    id="saveConfirmModal"
    class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
    role="dialog"
    aria-modal="true">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">

        <div class="flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-600">
            <svg class="size-6" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="1.8" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <h3 class="mt-4 text-lg font-bold text-ink">
            Simpan Perubahan Profil?
        </h3>

        <p class="mt-2 text-sm leading-relaxed text-muted">
            Apakah Anda yakin ingin menyimpan perubahan informasi profil?
            Pastikan seluruh data yang dimasukkan sudah benar.
        </p>

        <div class="mt-6 flex justify-end gap-3">

            <button
                type="button"
                onclick="hideSaveConfirm()"
                class="rounded-lg border border-line px-4 py-2.5 text-sm font-medium text-ink transition hover:bg-canvas">
                Periksa Lagi
            </button>

            <button
                type="button"
                onclick="confirmProfileSave()"
                class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                Ya, Simpan
            </button>

        </div>
    </div>
</div>


{{-- ================================================= --}}
{{-- POPUP KONFIRMASI BATAL EDIT --}}
{{-- ================================================= --}}

<div
    id="cancelConfirmModal"
    class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
    role="dialog"
    aria-modal="true">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">

        <div class="flex size-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
            <svg class="size-6" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="1.8"
                    d="M12 9v4m0 4h.01M10.3 3.9L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3l-7.5-13.1a2 2 0 00-3.4 0z" />
            </svg>
        </div>

        <h3 class="mt-4 text-lg font-bold text-ink">
            Batalkan Pengeditan?
        </h3>

        <p class="mt-2 text-sm leading-relaxed text-muted">
            Perubahan yang belum disimpan akan dibatalkan.
            Apakah Anda yakin ingin meninggalkan mode pengeditan?
        </p>

        <div class="mt-6 flex justify-end gap-3">

            <button
                type="button"
                onclick="hideCancelConfirm()"
                class="rounded-lg border border-line px-4 py-2.5 text-sm font-medium text-ink transition hover:bg-canvas">
                Lanjut Mengedit
            </button>

            <button
                type="button"
                onclick="confirmCancelEdit()"
                class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                Ya, Batalkan
            </button>

        </div>
    </div>
</div>


{{-- ================================================= --}}
{{-- JAVASCRIPT --}}
{{-- ================================================= --}}

<script>
    const editProfileModal = document.getElementById('editProfileModal');
    const saveConfirmModal = document.getElementById('saveConfirmModal');
    const cancelConfirmModal = document.getElementById('cancelConfirmModal');

    // Membuka modal edit profil
    function openEditProfile(openPhotoPicker = false) {

        editProfileModal.classList.remove('hidden');
        editProfileModal.classList.add('flex');

        document.body.classList.add('overflow-hidden');

        if (openPhotoPicker) {
            setTimeout(() => {
                document.getElementById('profile_photo').click();
            }, 150);
        }
    }


    // Menutup modal edit
    function closeEditProfile() {

        editProfileModal.classList.add('hidden');
        editProfileModal.classList.remove('flex');

        document.body.classList.remove('overflow-hidden');
    }


    // Menampilkan konfirmasi simpan
    function showSaveConfirm() {

        saveConfirmModal.classList.remove('hidden');
        saveConfirmModal.classList.add('flex');
    }


    function hideSaveConfirm() {

        saveConfirmModal.classList.add('hidden');
        saveConfirmModal.classList.remove('flex');
    }


    // Simpan setelah konfirmasi
    function confirmProfileSave() {

        const form = document.getElementById('profileForm');

        hideSaveConfirm();

        if (form) {
            form.requestSubmit();
        }
    }


    // Menampilkan konfirmasi batal
    function showCancelConfirm() {

        cancelConfirmModal.classList.remove('hidden');
        cancelConfirmModal.classList.add('flex');
    }


    function hideCancelConfirm() {

        cancelConfirmModal.classList.add('hidden');
        cancelConfirmModal.classList.remove('flex');
    }


    // Batalkan seluruh perubahan dan kembali ke profil awal
    function confirmCancelEdit() {

        window.location.href = "{{ route($profileRoutePrefix . '.profile') }}";
    }


    // Preview foto profil sebelum disimpan
    document.getElementById('profile_photo').addEventListener('change', function(event) {

        const file = event.target.files[0];

        if (!file) return;

        const fileName = document.getElementById('photoFileName');

        fileName.textContent = file.name;

        const imageUrl = URL.createObjectURL(file);

        const mainImage = document.getElementById('profileAvatarImage');
        const editImage = document.getElementById('editAvatarImage');

        const mainInitials = document.getElementById('profileAvatarInitials');
        const editInitials = document.getElementById('editAvatarInitials');

        [mainImage, editImage].forEach(function(image) {
            image.src = imageUrl;
            image.classList.remove('hidden');
        });

        [mainInitials, editInitials].forEach(function(initial) {
            initial.classList.add('hidden');
        });

    });


    // Membuka kembali modal jika validasi Laravel gagal
    document.addEventListener('DOMContentLoaded', function() {

        const hasErrors =
            editProfileModal?.dataset.hasErrors === '1';

        if (hasErrors) {
            openEditProfile();
        }

    });


    // Tutup modal konfirmasi dengan tombol Escape
    document.addEventListener('keydown', function(event) {

        if (event.key === 'Escape') {

            if (!cancelConfirmModal.classList.contains('hidden')) {
                hideCancelConfirm();
            } else if (!saveConfirmModal.classList.contains('hidden')) {
                hideSaveConfirm();
            } else if (!editProfileModal.classList.contains('hidden')) {
                showCancelConfirm();
            }

        }

    });
</script>

@endsection