<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Authentication — both entry points of the app.
 *
 * Web (session):   create / store / destroy — used by routes/web.php.
 * API (Sanctum):   login / logout / me      — used by routes/api.php.
 */
class AuthController extends Controller
{
    /**
     * GET /login — show the login page (no-store agar token CSRF tidak pernah basi di cache browser).
     */
    public function create(): Response|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (! $user->aktif) {
                Auth::logout();
                request()->session()->invalidate();
                request()->session()->regenerateToken();

                return $this->loginPageResponse();
            }

            return redirect()->route(
                $this->dashboardRoute($user->role)
            );
        }

        return $this->loginPageResponse();
    }

    /**
     * POST /login — web form login, session based.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identifier = trim($validated['email']);

        // Cari berdasarkan email atau username; peran dideteksi otomatis dari akun di database.
        $user = User::query()
            ->where(function ($query) use ($identifier) {
                $query->where('email', $identifier)
                    ->orWhere('username', $identifier);
            })
            ->where('aktif', true)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors([
                    'email' => 'Email/username atau kata sandi tidak sesuai.',
                ])
                ->withInput($request->only('email'));
        }

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        $user->forceFill(['login_terakhir' => now()])->save();

        return redirect()->route(
            $this->dashboardRoute($user->role)
        );
    }

    /**
     * POST /logout — web form logout, kills the session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda berhasil keluar dari SIGAP Inovasi.');
    }

    /**
     * POST /api/login — public.
     *
     * 200: { token, user } · 422: wrong credentials · 403: account disabled
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 422);
        }

        if (! $user->aktif) {
            return response()->json(['message' => 'Akun ini dinonaktifkan. Hubungi administrator.'], 403);
        }

        $user->forceFill(['login_terakhir' => now()])->save();

        return response()->json([
            'token' => $user->createToken('sigap-web')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'instansi' => $user->instansi,
            ],
        ]);
    }

    /**
     * POST /api/logout — requires login. Deletes the current token or ends stateful session, 204.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        return response()->json(null, 204);
    }

    /**
     * GET /api/me — requires login. Profile of the current user, 200.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'instansi' => $user->instansi,
            'aktif' => $user->aktif,
        ]);
    }

    private function loginPageResponse(): Response
    {
        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Dashboard route per role, shared by web redirect logic.
     */
    private function dashboardRoute(string $role): string
    {
        return match ($role) {
            User::ROLE_INOVATOR => 'inovator.index',
            User::ROLE_VERIFIKATOR => 'verifikator.dashboard',
            User::ROLE_ADMIN => 'admin.dashboard',
            default => 'login',
        };
    }
}
