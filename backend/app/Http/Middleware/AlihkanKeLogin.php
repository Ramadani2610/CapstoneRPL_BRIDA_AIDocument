<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AlihkanKeLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Belum terautentikasi.'], 401)
                : redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
