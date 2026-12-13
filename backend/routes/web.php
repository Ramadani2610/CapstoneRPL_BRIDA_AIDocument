<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Inovator\ProfileController;
use App\Http\Controllers\InovatorController;
use App\Http\Controllers\VerifikatorController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// =================================================
// HALAMAN UMUM
// =================================================

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->to(match (auth()->user()->role) {
        User::ROLE_ADMIN => route('admin.dashboard'),
        User::ROLE_VERIFIKATOR => route('verifikator.dashboard'),
        default => route('inovator.index'),
    });
});

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('login.attempt');
Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// =================================================
// ROLE ADMIN
// =================================================

Route::middleware(['auth.web', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/indikator', [AdminController::class, 'indikator'])->name('indikator.index');
    Route::post('/indikator/salin-tahun', [AdminController::class, 'salinTahunIndikator'])->name('indikator.salin-tahun');
    Route::put('/indikator/{indicator}', [AdminController::class, 'updateIndikator'])->name('indikator.update');
    Route::put('/indikator/{indicator}/tier/{tier}', [AdminController::class, 'updateTier'])->name('indikator.tier.update');

    // Ambang predikat per tahun (web)
    Route::post('/predikat', [AdminController::class, 'storePredikat'])->name('predikat.web.store');
    Route::put('/predikat/{predikat}', [AdminController::class, 'updatePredikat'])->name('predikat.web.update');
    Route::delete('/predikat/{predikat}', [AdminController::class, 'deletePredikat'])->name('predikat.web.delete');

    // Manajemen pengguna
    Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna.index');
    Route::post('/pengguna', [AdminController::class, 'storePengguna'])->name('pengguna.store');
    Route::put('/pengguna/{id}', [AdminController::class, 'updatePengguna'])->name('pengguna.update');
    Route::delete('/pengguna/{id}', [AdminController::class, 'deletePengguna'])->name('pengguna.delete');
    Route::post('/pengguna/{id}/toggle-status', [AdminController::class, 'togglePenggunaStatus'])->name('pengguna.toggle-status');
    Route::post('/pengguna/{id}/reset-password', [AdminController::class, 'resetPasswordPengguna'])->name('pengguna.reset-password');

    // Profil & keamanan admin
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// =================================================
// ROLE INOVATOR
//
// Route statis didefinisikan SEBELUM /{submission} agar
// "dashboard", "riwayat", dst. tidak tertelan wildcard.
// =================================================

Route::middleware(['auth.web', 'role:inovator'])->prefix('inovator')->name('inovator.')->group(function () {
    Route::get('/dashboard', [InovatorController::class, 'index'])->name('dashboard');
    Route::get('/pengajuan/baru', [InovatorController::class, 'create'])->name('pengajuan.baru');
    Route::post('/pengajuan/baru', [InovatorController::class, 'store'])->name('pengajuan.store');
    Route::get('/riwayat', [InovatorController::class, 'riwayat'])->name('riwayat');

    // Profil & keamanan inovator (harus di atas /{submission} agar tidak tertelan wildcard)
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Alur utama: daftar, buat, detail, ubah info dasar, parameter, bukti, ajukan, hapus draft.
    Route::get('/', [InovatorController::class, 'index'])->name('index');
    Route::get('/buat', [InovatorController::class, 'create'])->name('create');
    Route::post('/', [InovatorController::class, 'store'])->name('store');
    Route::get('/{submission}', [InovatorController::class, 'show'])->name('show');
    Route::put('/{submission}', [InovatorController::class, 'update'])->name('update');
    Route::delete('/{submission}', [InovatorController::class, 'destroy'])->name('destroy');
    Route::post('/{submission}/parameter', [InovatorController::class, 'simpanParameter'])->name('parameter.simpan');
    Route::delete('/{submission}/parameter/{indicator}', [InovatorController::class, 'hapusParameter'])->name('parameter.hapus');
    Route::post('/{submission}/evidence', [InovatorController::class, 'uploadEvidence'])
        ->middleware('throttle:30,1')
        ->name('evidence.upload');
    Route::get('/evidence/{evidence}/file', [InovatorController::class, 'fileEvidence'])->name('evidence.file');
    Route::delete('/evidence/{evidence}', [InovatorController::class, 'hapusEvidence'])->name('evidence.hapus');
    Route::get('/{submission}/submit', [InovatorController::class, 'submitSukses'])->name('submit.sukses');
    Route::post('/{submission}/submit', [InovatorController::class, 'submit'])->name('submit');
});

// =================================================
// ROLE VERIFIKATOR (juga dapat diakses Admin)
// =================================================

Route::middleware(['auth.web', 'role:verifikator,admin'])->prefix('verifikator')->name('verifikator.')->group(function () {
    Route::get('/dashboard', [VerifikatorController::class, 'dashboard'])->name('dashboard');
    Route::get('/antrian-review', [VerifikatorController::class, 'antrianReview'])->name('antrian-review');
    Route::get('/antrian-review/ai-progress', [VerifikatorController::class, 'antrianAiProgress'])
        ->middleware('throttle:120,1')
        ->name('antrian-review.ai-progress');
    Route::get('/review/{submission}', [VerifikatorController::class, 'review'])->name('review');
    Route::get('/review/{submission}/ai-status', [VerifikatorController::class, 'aiStatus'])
        ->middleware('throttle:120,1')
        ->name('review.ai-status');
    Route::get('/gagal-diproses', [VerifikatorController::class, 'gagalDiproses'])->name('gagal-diproses');
    Route::get('/riwayat-audit', [VerifikatorController::class, 'riwayatAudit'])->name('riwayat-audit');
    Route::get('/evidence/{evidence}/file', [VerifikatorController::class, 'fileEvidence'])->name('evidence.file');

    // Aksi pipeline AI + keputusan verifikator (human-in-the-loop).
    Route::post('/review/{submission}/run-ai', [VerifikatorController::class, 'runAi'])
        ->middleware('throttle:15,1')
        ->name('review.run-ai');
    Route::post('/review/{submission}/keputusan', [VerifikatorController::class, 'storeDecision'])->name('keputusan.store');
    Route::post('/review/{submission}/minta-revisi', [VerifikatorController::class, 'requestRevisi'])->name('minta-revisi');
    Route::post('/review/{submission}/tolak', [VerifikatorController::class, 'reject'])->name('tolak');
    Route::post('/antrian-review/retry', [VerifikatorController::class, 'retryAntrian'])
        ->middleware('throttle:15,1')
        ->name('antrian-review.retry');
    Route::post('/gagal-diproses/{id}/retry', [VerifikatorController::class, 'retryJob'])
        ->middleware('throttle:15,1')
        ->name('retry-job');

    // Profil & keamanan verifikator
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
