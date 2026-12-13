<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CatatAudit
{
    public function handle(Request $request, Closure $next): Response
    {
        // Tangkap user sebelum $next() agar aksi POST /logout tetap tercatat dengan aktor yang benar.
        $aktorSebelum = $request->user();

        $response = $next($request);

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        // Hanya catat mutasi yang benar-benar berhasil (2xx / 3xx tanpa error validasi atau flash error).
        // Mencegah 401/403/404/422/429/5xx dan brute-force login gagal mencemari jejak audit.
        if ($response->getStatusCode() >= 400) {
            return $response;
        }

        if ($request->hasSession()) {
            $session = $request->session();
            if ($session->has('errors') || $session->has('error')) {
                return $response;
            }
        }

        $adalahLogin = str_contains($request->path(), 'login');
        $adalahLogout = str_contains($request->path(), 'logout');

        // Untuk endpoint login, hanya catat bila autentikasi berhasil (user sudah terikat atau response JSON punya token/user).
        if ($adalahLogin && $request->user() === null) {
            return $response;
        }

        $aktor = $request->user() ?? ($adalahLogout ? $aktorSebelum : null);

        if ($aktor !== null) {
            try {
                AuditLog::create([
                    'user_id' => $aktor->id,
                    'aksi' => strtolower($request->method()),
                    'entitas' => $request->path(),
                    'entitas_id' => $this->entitasId($request),
                    'ip' => $request->ip(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Gagal mencatat audit log: '.$e->getMessage(), [
                    'path' => $request->path(),
                    'user_id' => $aktor->id,
                ]);
            }
        }

        return $response;
    }

    private function entitasId(Request $request): ?int
    {
        foreach ($request->segments() as $segment) {
            if (ctype_digit($segment)) {
                return (int) $segment;
            }
        }

        return null;
    }
}
