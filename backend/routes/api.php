<?php

use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\IndicatorController as AdminIndicatorController;
use App\Http\Controllers\Admin\ParameterController;
use App\Http\Controllers\Admin\PredikatController;
use App\Http\Controllers\Admin\StatistikController;
use App\Http\Controllers\Admin\SubmissionAdminController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuditFeedController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DecisionController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\IndicatorPublicController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/*
| Routes in this file are prefixed with /api by Laravel.
|
| Status codes used consistently:
|   200 OK · 201 Created · 202 Accepted (queued)
|   204 No Content · 401 Not logged in · 403 Wrong role
|   404 Not found · 409 Conflict · 422 Validation failed
|   501 Placeholder (not implemented yet)
*/

// Rate limited: 5 attempts per minute
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('auth.login');

// Enable session auth for same-origin requests (Blade SPA → API on same domain)
Route::middleware([EnsureFrontendRequestsAreStateful::class, 'auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('auth.me');

    // Read by every logged-in role
    Route::get('/indikators', [IndicatorPublicController::class, 'index'])->name('indikators.index');
    Route::get('/predikat', [IndicatorPublicController::class, 'predikat'])->name('predikat.index');

    // Terbuka untuk semua role; otorisasi per-berkas (pemilik, verifikator,
    // admin) ditegakkan di EvidenceController::file.
    Route::get('/evidences/{evidence}/file', [EvidenceController::class, 'file'])->name('evidences.file');

    Route::middleware('role:inovator')->group(function () {
        Route::get('/dashboard/inovator', [SubmissionController::class, 'dashboard'])->name('inovator.dashboard.api');

        Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::post('/submissions', [SubmissionController::class, 'store'])->name('submissions.store');
        Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
        Route::put('/submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
        Route::delete('/submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');

        // {indicator} is the indicator KODE (21..44), not the id
        Route::get('/submissions/{submission}/parameters', [SubmissionController::class, 'parameters'])->name('submissions.parameters');
        Route::put('/submissions/{submission}/parameters/{indicator}', [SubmissionController::class, 'simpanParameter'])->name('submissions.parameters.simpan');
        Route::delete('/submissions/{submission}/parameters/{indicator}', [SubmissionController::class, 'hapusParameter'])->name('submissions.parameters.hapus');

        Route::post('/submissions/{submission}/evidences', [EvidenceController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('evidences.store');
        Route::delete('/evidences/{evidence}', [EvidenceController::class, 'destroy'])->name('evidences.destroy');

        Route::post('/submissions/{submission}/submit', [SubmissionController::class, 'submit'])->name('submissions.submit');
        Route::get('/submissions/{submission}/riwayat', [SubmissionController::class, 'riwayat'])->name('submissions.riwayat');
    });

    Route::middleware('role:verifikator')->group(function () {
        Route::get('/dashboard/verifikator', [QueueController::class, 'dashboard'])->name('verifikator.dashboard.api');

        Route::get('/queue', [QueueController::class, 'index'])->name('queue.index');
        Route::get('/queue/{submission}', [QueueController::class, 'show'])->name('queue.show');

        Route::post('/submissions/{submission}/run-ai', [AssessmentController::class, 'run'])
            ->middleware('throttle:15,1')
            ->name('assessments.run');
        Route::get('/submissions/{submission}/assessments', [AssessmentController::class, 'index'])->name('assessments.index');

        Route::post('/submissions/{submission}/decisions', [DecisionController::class, 'store'])->name('decisions.store');
        Route::get('/submissions/{submission}/decisions', [DecisionController::class, 'index'])->name('decisions.index');
        Route::post('/submissions/{submission}/request-revision', [DecisionController::class, 'mintaRevisi'])->name('decisions.revisi');
        Route::post('/submissions/{submission}/reject', [DecisionController::class, 'tolak'])->name('decisions.tolak');

        Route::get('/failed-jobs', [QueueController::class, 'failedJobs'])->name('queue.failed');
        Route::post('/failed-jobs/{id}/retry', [QueueController::class, 'retry'])
            ->middleware('throttle:15,1')
            ->name('queue.failed.retry');

        Route::get('/audit', [AuditFeedController::class, 'index'])->name('audit.feed');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [StatistikController::class, 'dashboard'])->name('dashboard.api');

        Route::get('/indicators', [AdminIndicatorController::class, 'index'])->name('indicators.index');
        Route::get('/indicators/{indicator}', [AdminIndicatorController::class, 'show'])->name('indicators.show');
        Route::put('/indicators/{indicator}', [AdminIndicatorController::class, 'update'])->name('indicators.update');

        Route::get('/indicators/{indicator}/parameters', [ParameterController::class, 'index'])->name('parameters.index');
        Route::post('/indicators/{indicator}/parameters', [ParameterController::class, 'store'])->name('parameters.store');
        Route::put('/parameters/{tier}', [ParameterController::class, 'update'])->name('parameters.update');
        Route::delete('/parameters/{tier}', [ParameterController::class, 'destroy'])->name('parameters.destroy');

        Route::get('/predikat', [PredikatController::class, 'index'])->name('predikat.index');
        Route::post('/predikat', [PredikatController::class, 'store'])->name('predikat.store');
        Route::put('/predikat/{predikat}', [PredikatController::class, 'update'])->name('predikat.update');
        Route::delete('/predikat/{predikat}', [PredikatController::class, 'destroy'])->name('predikat.destroy');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'ubahStatus'])->name('users.status');
        Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/submissions', [SubmissionAdminController::class, 'index'])->name('submissions.index');
        Route::get('/log-audit', [AdminAuditLogController::class, 'index'])->name('log-audit.index');
    });
});
