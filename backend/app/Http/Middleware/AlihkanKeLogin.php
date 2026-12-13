<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan request berasal dari pengguna terautentikasi dengan status akun aktif.
 * Dipakai langsung sebagai middleware `auth.web` dan oleh `PastikanRole`.
 */
class AlihkanKeLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($penolakan = self::periksaAktif($request)) {
            return $penolakan;
        }

        return $next($request);
    }

    public static function periksaAktif(Request $request): ?Response
    {
        $user = $request->user();

        if ($user === null) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Belum terautentikasi. Silakan login terlebih dahulu.'], 401)
                : redirect()->guest(route('login'));
        }

        if (! $user->aktif) {
            if (! $request->expectsJson() && Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.']);
            }

            return response()->json([
                'message' => 'Akun ini dinonaktifkan. Hubungi administrator.',
            ], 403);
        }

        return null;
    }
}
