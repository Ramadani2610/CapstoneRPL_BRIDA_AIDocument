@extends('layouts.app')

@section('title', 'Manajemen Pengguna — Admin')

@php
    $roleBadge = [
        'admin' => 'bg-rose-50 text-rose-700',
        'verifikator' => 'bg-amber-50 text-amber-700',
        'inovator' => 'bg-sky-50 text-sky-700',
    ];

    $filters = $filters ?? ['role' => 'semua', 'q' => '', 'status' => ''];
    $currentRole = $filters['role'] ?: 'semua';

    $userItems = method_exists($users, 'getCollection') ? $users->getCollection() : $users;
    $userPayloads = $userItems->mapWithKeys(fn ($u) => [
        $u->id => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'instansi' => $u->instansi ?? '',
            'role' => $u->role,
            'aktif' => (bool) $u->aktif,
            'update_url' => route('admin.pengguna.update', ['id' => $u->id]),
            'delete_url' => route('admin.pengguna.delete', ['id' => $u->id]),
            'reset_password_url' => route('admin.pengguna.reset-password', ['id' => $u->id]),
        ],
    ]);
@endphp

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 hover:text-maroon">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3v-6h6v6h3a1 1 0 001-1V10"/>
            </svg>
            <span>Dashboard</span>
        </a>
        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="font-medium text-slate-700" aria-current="page">Kelola Pengguna</span>
    </nav>

    {{-- Heading --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Kelola Akun Pengguna</h1>
            <p class="mt-1 text-sm text-slate-500">
                Atur akses inovator perangkat daerah, verifikator BRIDA, dan administrator sistem.
            </p>
        </div>

        <button
            type="button"
            data-add-user
            class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white transition hover:bg-maroon-hover"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Pengguna
        </button>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white">
        {{-- Tabs & Search (Server-side) --}}
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter peran pengguna">
                @foreach (['semua' => 'Semua', 'admin' => 'Administrator', 'verifikator' => 'Verifikator', 'inovator' => 'Inovator'] as $key => $label)
                    @php $active = $currentRole === $key; @endphp
                    <a
                        href="{{ route('admin.pengguna.index', array_filter(['role' => $key === 'semua' ? null : $key, 'q' => $filters['q']])) }}"
                        role="tab"
                        aria-selected="{{ $active ? 'true' : 'false' }}"
                        class="rounded-full px-3 py-1.5 text-sm font-medium transition {{ $active ? 'bg-maroon text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                    >
                        {{ $label }}
                        <span class="ml-1.5 text-xs opacity-80">{{ $count_per_role[$key] }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.pengguna.index') }}" class="flex w-full items-center gap-2 sm:w-80">
                @if ($currentRole !== 'semua')
                    <input type="hidden" name="role" value="{{ $currentRole }}">
                @endif
                <div class="relative flex-1">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                        <path d="M21 21l-4.35-4.35" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <label for="userSearch" class="sr-only">Cari pengguna</label>
                    <input
                        id="userSearch"
                        name="q"
                        type="search"
                        value="{{ $filters['q'] }}"
                        placeholder="Cari nama, email, atau instansi"
                        class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon"
                    />
                </div>
                <button type="submit" class="cursor-pointer rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Cari
                </button>
            </form>
        </div>

        {{-- Table desktop --}}
        <div class="hidden overflow-x-auto lg:block" tabindex="0" role="region" aria-label="Tabel daftar pengguna">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                        <th scope="col" class="px-5 py-3">Pengguna</th>
                        <th scope="col" class="px-5 py-3">Instansi</th>
                        <th scope="col" class="px-5 py-3">Peran</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Login Terakhir</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr class="border-b border-slate-50 last:border-0">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$user" size="sm" tone="neutral" />
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-700">{{ $user->instansi ?: '—' }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $roleBadge[$user->role] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $role_options[$user->role] ?? ucfirst($user->role) }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.pengguna.toggle-status', $user->id) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium" aria-label="Ubah status {{ $user->name }}">
                                        <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition {{ $user->aktif ? 'bg-emerald-500' : 'bg-slate-300' }}">
                                            <span class="inline-block h-4 w-4 rounded-full bg-white shadow transition {{ $user->aktif ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                        </span>
                                        <span class="{{ $user->aktif ? 'text-slate-700' : 'text-slate-400' }}">
                                            {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">
                                {{ $user->login_terakhir?->diffForHumans() ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($user->id !== auth()->id())
                                        <button
                                            type="button"
                                            data-reset-password="{{ $user->id }}"
                                            class="cursor-pointer rounded-lg p-2 text-slate-500 transition hover:bg-amber-50 hover:text-amber-700"
                                            title="Reset Kata Sandi {{ $user->name }}"
                                            aria-label="Reset Kata Sandi {{ $user->name }}"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                            </svg>
                                        </button>
                                    @endif
                                    <button
                                        type="button"
                                        data-edit-user="{{ $user->id }}"
                                        class="cursor-pointer rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="Edit {{ $user->name }}"
                                        aria-label="Edit {{ $user->name }}"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.536L16.732 3.732z"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        data-delete-user="{{ $user->id }}"
                                        class="cursor-pointer rounded-lg p-2 text-slate-500 transition hover:bg-rose-50 hover:text-rose-700"
                                        title="Hapus {{ $user->name }}"
                                        aria-label="Hapus {{ $user->name }}"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M1 7h22M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada pengguna yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Card mobile --}}
        <div class="block space-y-3 p-4 lg:hidden">
            @forelse ($users as $user)
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start gap-3">
                        <x-avatar :user="$user" size="md" tone="neutral" />
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-slate-800">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $roleBadge[$user->role] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $role_options[$user->role] ?? ucfirst($user->role) }}
                        </span>
                        <span class="truncate text-xs text-slate-600">{{ $user->instansi ?: '—' }}</span>
                    </div>
                    <div class="mt-3 flex items-center justify-end gap-1 border-t border-slate-100 pt-2">
                        @if ($user->id !== auth()->id())
                            <button type="button" data-reset-password="{{ $user->id }}" class="cursor-pointer rounded-lg px-2.5 py-1 text-xs font-medium text-amber-700 hover:bg-amber-50">Reset Sandi</button>
                        @endif
                        <button type="button" data-edit-user="{{ $user->id }}" class="cursor-pointer rounded-lg px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</button>
                        <button type="button" data-delete-user="{{ $user->id }}" class="cursor-pointer rounded-lg px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-slate-500">Tidak ada pengguna yang cocok.</p>
            @endforelse
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
            <span>Menampilkan {{ $users->count() }} dari {{ method_exists($users, 'total') ? $users->total() : $users->count() }} pengguna</span>
            @if (method_exists($users, 'hasPages') && $users->hasPages())
                <div>{{ $users->links() }}</div>
            @endif
        </div>
    </div>
</div>

{{-- Dialog Tambah / Edit Pengguna --}}
<dialog id="userFormModal" closedby="any" aria-labelledby="userFormTitle" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
    <div class="border-b border-slate-100 px-6 py-4">
        <h2 id="userFormTitle" class="text-lg font-bold text-slate-900">Tambah Pengguna</h2>
        <p id="userFormSubtitle" class="mt-1 text-sm text-slate-500">Kata sandi sementara akan ditampilkan setelah pengguna ditambahkan.</p>
    </div>

    <form id="userForm" method="POST" action="{{ route('admin.pengguna.store') }}" class="space-y-4 px-6 py-5">
        @csrf
        <input type="hidden" name="_method" id="userFormMethod" value="">

        <div>
            <label for="userFormName" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap<span class="ml-0.5 text-rose-600">*</span></label>
            <input type="text" name="name" id="userFormName" autocomplete="name" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
        </div>

        <div>
            <label for="userFormEmail" class="mb-1 block text-sm font-medium text-slate-700">Email Dinas<span class="ml-0.5 text-rose-600">*</span></label>
            <input type="email" name="email" id="userFormEmail" autocomplete="email" required placeholder="nama@makassarkota.go.id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
        </div>

        <div>
            <label for="userFormInstansi" class="mb-1 block text-sm font-medium text-slate-700">OPD / Instansi<span class="ml-0.5 text-rose-600">*</span></label>
            <input type="text" name="instansi" id="userFormInstansi" list="opdOptionsList" required placeholder="Pilih atau ketik nama OPD / Instansi" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
            <datalist id="opdOptionsList">
                @foreach ($opd_options as $opd)
                    <option value="{{ $opd }}"></option>
                @endforeach
            </datalist>
        </div>

        <div>
            <label for="userFormRole" class="mb-1 block text-sm font-medium text-slate-700">Peran</label>
            <select name="role" id="userFormRole" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon">
                <option value="inovator">Inovator</option>
                <option value="verifikator">Verifikator</option>
                <option value="admin">Administrator</option>
            </select>
        </div>

        <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
            <div>
                <p class="text-sm font-medium text-slate-700">Status Akun</p>
                <p id="userFormAktifSubtext" class="text-xs text-slate-500">Aktif — pengguna dapat masuk.</p>
            </div>
            <label for="userFormAktif" class="relative inline-flex cursor-pointer items-center">
                <input type="hidden" name="aktif" value="0">
                <input type="checkbox" name="aktif" id="userFormAktif" value="1" checked class="peer sr-only">
                <span class="relative inline-flex h-5 w-9 items-center rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-checked:[&>span]:translate-x-4">
                    <span class="inline-block h-4 w-4 translate-x-0.5 rounded-full bg-white shadow transition"></span>
                </span>
            </label>
        </div>

        <div class="-mx-6 -mb-5 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
            <button type="button" data-dialog-close="userFormModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" id="userFormSubmit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white hover:bg-maroon-hover">Tambah Pengguna</button>
        </div>
    </form>
</dialog>

{{-- Dialog Konfirmasi Reset Password --}}
<dialog id="resetPasswordModal" closedby="any" aria-labelledby="resetPasswordTitle" class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
    <h2 id="resetPasswordTitle" class="mb-2 text-lg font-bold text-slate-900">Reset Kata Sandi?</h2>
    <p class="mb-6 text-sm text-slate-600">
        Kata sandi sementara baru (12 karakter acak) akan dibuat dan seluruh sesi serta token API pengguna ini akan dicabut.
    </p>
    <form id="resetPasswordForm" method="POST" action="">
        @csrf
        <div class="flex items-center justify-end gap-3">
            <button type="button" data-dialog-close="resetPasswordModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white hover:bg-maroon-hover">Ya, Reset Sandi</button>
        </div>
    </form>
</dialog>

{{-- Dialog Konfirmasi Hapus --}}
<dialog id="deleteModal" closedby="any" aria-labelledby="deleteModalTitle" class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
    <h2 id="deleteModalTitle" class="mb-2 text-lg font-bold text-slate-900">Hapus Pengguna?</h2>
    <p class="mb-6 text-sm text-slate-600">
        Jika akun belum memiliki riwayat aktivitas, akun akan dihapus permanen. Jika sudah memiliki riwayat pengajuan, keputusan, atau log audit, akun akan otomatis dinonaktifkan agar jejak audit tetap utuh.
    </p>
    <form id="deleteForm" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="flex items-center justify-end gap-3">
            <button type="button" data-dialog-close="deleteModal" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="submit" class="cursor-pointer rounded-lg bg-rose-700 px-4 py-2 text-sm font-medium text-white hover:bg-rose-800">Ya, Lanjutkan</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const usersMap = @js($userPayloads);
    const storeUrl = @js(route('admin.pengguna.store'));
    const userFormModal = document.getElementById('userFormModal');
    const resetPasswordModal = document.getElementById('resetPasswordModal');
    const deleteModal = document.getElementById('deleteModal');
    const userForm = document.getElementById('userForm');
    const resetPasswordForm = document.getElementById('resetPasswordForm');
    const deleteForm = document.getElementById('deleteForm');
    const aktifInput = document.getElementById('userFormAktif');
    const aktifSub = document.getElementById('userFormAktifSubtext');

    function syncAktifSubtext() {
        if (!aktifInput || !aktifSub) return;
        aktifSub.textContent = aktifInput.checked
            ? 'Aktif — pengguna dapat masuk.'
            : 'Nonaktif — pengguna tidak dapat masuk.';
    }

    function openUserForm(mode, userData) {
        if (!userFormModal || !userForm) return;
        const title = document.getElementById('userFormTitle');
        const subtitle = document.getElementById('userFormSubtitle');
        const methodInput = document.getElementById('userFormMethod');
        const submitBtn = document.getElementById('userFormSubmit');

        if (mode === 'edit' && userData) {
            title.textContent = 'Edit Pengguna';
            subtitle.textContent = userData.email || '';
            submitBtn.textContent = 'Simpan Perubahan';
            userForm.action = userData.update_url;
            methodInput.value = 'PUT';
            document.getElementById('userFormName').value = userData.name || '';
            document.getElementById('userFormEmail').value = userData.email || '';
            document.getElementById('userFormInstansi').value = userData.instansi || '';
            document.getElementById('userFormRole').value = userData.role || 'inovator';
            aktifInput.checked = !!userData.aktif;
        } else {
            title.textContent = 'Tambah Pengguna';
            subtitle.textContent = 'Kata sandi sementara akan ditampilkan setelah pengguna ditambahkan.';
            submitBtn.textContent = 'Tambah Pengguna';
            userForm.action = storeUrl;
            methodInput.value = '';
            userForm.reset();
            aktifInput.checked = true;
        }
        syncAktifSubtext();
        userFormModal.showModal();
    }

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-add-user]')) {
            openUserForm('tambah', null);
            return;
        }
        const editBtn = e.target.closest('[data-edit-user]');
        if (editBtn) {
            openUserForm('edit', usersMap[editBtn.getAttribute('data-edit-user')]);
            return;
        }
        const resetBtn = e.target.closest('[data-reset-password]');
        if (resetBtn) {
            const u = usersMap[resetBtn.getAttribute('data-reset-password')];
            if (!u || !resetPasswordModal || !resetPasswordForm) return;
            document.getElementById('resetPasswordTitle').textContent = `Reset Kata Sandi ${u.name}?`;
            resetPasswordForm.action = u.reset_password_url;
            resetPasswordModal.showModal();
            return;
        }
        const delBtn = e.target.closest('[data-delete-user]');
        if (delBtn) {
            const u = usersMap[delBtn.getAttribute('data-delete-user')];
            if (!u || !deleteModal || !deleteForm) return;
            document.getElementById('deleteModalTitle').textContent = `Hapus ${u.name}?`;
            deleteForm.action = u.delete_url;
            deleteModal.showModal();
        }
    });

    aktifInput?.addEventListener('change', syncAktifSubtext);
})();
</script>
@endsection
