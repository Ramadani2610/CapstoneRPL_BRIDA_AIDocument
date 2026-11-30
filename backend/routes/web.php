
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\VerifikatorController;
use App\Http\Controllers\Inovator\ProfileController;


// =================================================
// HALAMAN UMUM
// =================================================

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [AuthController::class, 'create'])
    ->name('login');

Route::post('/login', [AuthController::class, 'store'])
    ->name('login.authenticate');

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');


// =================================================
// ROLE ADMIN
// =================================================

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {

        Route::get('/dashboard', [AdminController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/indikator', [AdminController::class, 'indikator'])
            ->name('indikator.index');

        Route::get('/pengguna', [AdminController::class, 'pengguna'])
            ->name('pengguna.index');

        Route::post('/pengguna', [AdminController::class, 'storePengguna'])
            ->name('pengguna.store');

        Route::put('/pengguna/{id}', [AdminController::class, 'updatePengguna'])
            ->name('pengguna.update');

        Route::delete('/pengguna/{id}', [AdminController::class, 'deletePengguna'])
            ->name('pengguna.delete');

        Route::post('/pengguna/{id}/toggle-status', [AdminController::class, 'togglePenggunaStatus'])
            ->name('pengguna.toggle-status');

        // Profil Admin
        Route::get('/profil', [ProfileController::class, 'show'])
            ->name('profile');

        Route::put('/profil', [ProfileController::class, 'update'])
            ->name('profile.update');
    });


// =================================================
// ROLE INOVATOR
// =================================================

Route::prefix('inovator')
    ->name('inovator.')
    ->middleware(['auth', 'role:inovator'])
    ->group(function () {

        Route::get('/dashboard', function () {
            return view('inovator.dashboard');
        })->name('dashboard');

        Route::get('/pengajuan/baru', function () {
            return view('inovator.pengajuan-baru');
        })->name('pengajuan.baru');

        Route::post('/pengajuan/baru', function () {
            return redirect()->route('inovator.dashboard');
        })->name('pengajuan.store');

        Route::get('/riwayat', function () {
            return view('inovator.riwayat');
        })->name('riwayat');

        // Profil Inovator
        Route::get('/profil', [ProfileController::class, 'show'])
            ->name('profile');

        Route::put('/profil', [ProfileController::class, 'update'])
            ->name('profile.update');
    });


// =================================================
// ROLE VERIFIKATOR
// =================================================

Route::prefix('verifikator')
    ->name('verifikator.')
    ->middleware(['auth', 'role:verifikator'])
    ->group(function () {

        Route::get('/dashboard', [VerifikatorController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/antrian-review', [VerifikatorController::class, 'antrianReview'])
            ->name('antrian-review');

        Route::get('/riwayat-audit', [VerifikatorController::class, 'riwayatAudit'])
            ->name('riwayat-audit');

        Route::get('/review/{id}', function ($id) {
            return view('verifikator.review-detail');
        })->name('review');

        // Profil Verifikator
        Route::get('/profil', [ProfileController::class, 'show'])
            ->name('profile');

        Route::put('/profil', [ProfileController::class, 'update'])
            ->name('profile.update');
    });
