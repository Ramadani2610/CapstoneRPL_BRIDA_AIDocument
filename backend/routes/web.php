<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\InovatorController;
use App\Http\Controllers\VerifikatorController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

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

Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth.web', 'role:inovator'])->prefix('inovator')->name('inovator.')->group(function () {
    Route::get('/', [InovatorController::class, 'index'])->name('index');
    Route::get('/buat', [InovatorController::class, 'create'])->name('create');
    Route::post('/', [InovatorController::class, 'store'])->name('store');
    Route::get('/{submission}', [InovatorController::class, 'show'])->name('show');
    Route::post('/{submission}/parameter', [InovatorController::class, 'simpanParameter'])->name('parameter.simpan');
    Route::post('/{submission}/evidence', [InovatorController::class, 'uploadEvidence'])->name('evidence.upload');
    Route::delete('/evidence/{evidence}', [InovatorController::class, 'hapusEvidence'])->name('evidence.hapus');
    Route::post('/{submission}/submit', [InovatorController::class, 'submit'])->name('submit');
});

Route::middleware(['auth.web', 'role:verifikator'])->prefix('verifikator')->name('verifikator.')->group(function () {
    Route::get('/dashboard', [VerifikatorController::class, 'dashboard'])->name('dashboard');
    Route::get('/antrian-review', [VerifikatorController::class, 'antrianReview'])->name('antrian-review');
    Route::get('/review/{submission}', [VerifikatorController::class, 'review'])->name('review');
    Route::get('/gagal-diproses', [VerifikatorController::class, 'gagalDiproses'])->name('gagal-diproses');
    Route::get('/riwayat-audit', [VerifikatorController::class, 'riwayatAudit'])->name('riwayat-audit');
});

Route::middleware(['auth.web', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/indikator', [AdminController::class, 'indikator'])->name('indikator.index');
    Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna.index');
    Route::post('/pengguna', [AdminController::class, 'storePengguna'])->name('pengguna.store');
    Route::put('/pengguna/{id}', [AdminController::class, 'updatePengguna'])->name('pengguna.update');
    Route::delete('/pengguna/{id}', [AdminController::class, 'deletePengguna'])->name('pengguna.delete');
    Route::post('/pengguna/{id}/toggle-status', [AdminController::class, 'togglePenggunaStatus'])->name('pengguna.toggle-status');
});
