<dialog
    id="logoutModal"
    closedby="any"
    aria-labelledby="logoutModalTitle"
    class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl"
>
    <h1 id="logoutModalTitle" class="text-lg font-semibold text-slate-900">
        Konfirmasi Keluar
    </h1>

    <p class="mt-2 text-sm leading-6 text-slate-600">
        Apakah Anda yakin ingin keluar dari sesi aplikasi SIGAP Inovasi?
    </p>

    <div class="mt-6 flex justify-end gap-3">
        <button
            type="button"
            autofocus
            data-dialog-close="logoutModal"
            class="cursor-pointer rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
        >
            Batal
        </button>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="inline-flex cursor-pointer items-center rounded-lg bg-maroon px-4 py-2 text-sm font-medium text-white transition hover:bg-maroon-hover"
            >
                Ya, Keluar
            </button>
        </form>
    </div>
</dialog>
