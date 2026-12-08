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
        $response = $next($request);

        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && $request->user() !== null) {
            try {
                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'aksi' => strtolower($request->method()),
                    'entitas' => $request->path(),
                    'entitas_id' => $this->entitasId($request),
                    'ip' => $request->ip(),
                ]);
            } catch (\Throwable $e) {
                // Audit tidak boleh menggagalkan request utama; log-nya saja yang perlu terlihat di production.
                Log::warning('Gagal mencatat audit log: '.$e->getMessage(), [
                    'path' => $request->path(),
                    'user_id' => $request->user()?->id,
                ]);
            }
        }

        return $response;
    }

    private function entitasId(Request $request): ?int
    {
        foreach (array_reverse($request->segments()) as $segment) {
            if (ctype_digit($segment)) {
                return (int) $segment;
            }
        }

        return null;
    }
}
