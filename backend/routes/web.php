<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VerifikatorController;

Route::get('/', function () {
    return view('welcome');
});

// FIXME: tambah middleware ['auth', 'role:admin'] saat auth + PastikanRole tersedia di branch
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/indikator', [App\Http\Controllers\AdminController::class, 'indikator'])->name('indikator.index');
    Route::get('/pengguna', [App\Http\Controllers\AdminController::class, 'pengguna'])->name('pengguna.index');
    Route::post('/pengguna', [App\Http\Controllers\AdminController::class, 'storePengguna'])->name('pengguna.store');
    Route::put('/pengguna/{id}', [App\Http\Controllers\AdminController::class, 'updatePengguna'])->name('pengguna.update');
    Route::delete('/pengguna/{id}', [App\Http\Controllers\AdminController::class, 'deletePengguna'])->name('pengguna.delete');
    Route::post('/pengguna/{id}/toggle-status', [App\Http\Controllers\AdminController::class, 'togglePenggunaStatus'])->name('pengguna.toggle-status');
});
Route::get('/verifikator/dashboard', [VerifikatorController::class, 'dashboard'])
    ->name('verifikator.dashboard');

Route::get('/verifikator/antrian-review', [VerifikatorController::class, 'antrianReview'])
    ->name('verifikator.antrian-review');

Route::get('/verifikator/riwayat-audit', [VerifikatorController::class, 'riwayatAudit'])
    ->name('verifikator.riwayat-audit');

Route::get('/verifikator/review/{id}', function ($id) {
    return view('verifikator.review-detail');
})->name('verifikator.review');
