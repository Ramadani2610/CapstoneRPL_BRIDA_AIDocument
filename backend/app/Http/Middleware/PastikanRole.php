<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanRole
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        if ($penolakan = AlihkanKeLogin::periksaAktif($request)) {
            return $penolakan;
        }

        $user = $request->user();
        $peranDiizinkan = $peran;

        if (in_array('verifikator', $peran, true) && ! in_array('admin', $peranDiizinkan, true)) {
            $peranDiizinkan[] = 'admin';
        }

        if (! in_array($user->role, $peranDiizinkan, true)) {
            $pesan = 'Akses ditolak. Halaman ini hanya untuk: '.implode(', ', $peranDiizinkan).'.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $pesan,
                    'role_anda' => $user->role,
                ], 403);
            }

            abort(403, $pesan);
        }

        return $next($request);
    }
}
