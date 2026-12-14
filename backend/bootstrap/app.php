<?php

use App\Http\Middleware\AlihkanKeLogin;
use App\Http\Middleware\CatatAudit;
use App\Http\Middleware\PastikanApiJson;
use App\Http\Middleware\PastikanRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Route middleware aliases, used as 'role:admin' and friends.
        $middleware->alias([
            'role' => PastikanRole::class,
            'auth.web' => AlihkanKeLogin::class,
        ]);

        // Always answer JSON for /api/* requests.
        $middleware->append(PastikanApiJson::class);

        // Audit trail: every request that changes data, API and Blade alike.
        $middleware->api(append: [CatatAudit::class]);
        $middleware->web(append: [CatatAudit::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Tangani 419 Page Expired (token CSRF basi/kedaluwarsa) dengan redirect halus
        // alih-alih menampilkan halaman error 419 mentah saat pengguna mencoba login atau submit form.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request): Response {
            if ($response->getStatusCode() !== 419 || $request->expectsJson()) {
                return $response;
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            if ($request->is('login') || $request->routeIs('login.attempt')) {
                return redirect()
                    ->route('login')
                    ->withInput($request->except('password', '_token'))
                    ->withErrors([
                        'email' => 'Sesi halaman login telah kedaluwarsa. Silakan coba masuk kembali.',
                    ]);
            }

            return redirect()
                ->back()
                ->withInput($request->except('password', 'password_confirmation', 'current_password', '_token'))
                ->with('error', 'Sesi halaman telah kedaluwarsa. Silakan ulangi aksi Anda.');
        });
    })->create();
