<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanRole
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Belum terautentikasi. Silakan login terlebih dahulu.',
            ], 401);
        }

        $peranDiizinkan = $peran;
        if (in_array('verifikator', $peran, true) && ! in_array('admin', $peranDiizinkan, true)) {
            $peranDiizinkan[] = 'admin';
        }

        if (! in_array($user->role, $peranDiizinkan, true)) {
            return response()->json([
                'message' => 'Akses ditolak. Halaman ini hanya untuk: '.implode(', ', $peranDiizinkan).'.',
                'role_anda' => $user->role,
            ], 403);
        }

        return $next($request);
    }
}
