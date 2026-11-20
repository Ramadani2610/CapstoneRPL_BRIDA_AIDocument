<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\VerifikatorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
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

// FIXME: add ['auth', 'role:admin'] middleware once auth + PastikanRole lands on this branch
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/indikator', [AdminController::class, 'indikator'])->name('indikator.index');
    Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna.index');
    Route::post('/pengguna', [AdminController::class, 'storePengguna'])->name('pengguna.store');
    Route::put('/pengguna/{id}', [AdminController::class, 'updatePengguna'])->name('pengguna.update');
    Route::delete('/pengguna/{id}', [AdminController::class, 'deletePengguna'])->name('pengguna.delete');
    Route::post('/pengguna/{id}/toggle-status', [AdminController::class, 'togglePenggunaStatus'])->name('pengguna.toggle-status');
});