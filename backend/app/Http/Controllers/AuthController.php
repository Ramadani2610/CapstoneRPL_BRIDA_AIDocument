<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(
                $this->dashboardRoute(Auth::user()->role)
            );
        }

        return view('auth.login');
    }

    /**
     * Memproses login pengguna.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'role' => ['required', 'in:inovator,verifikator,admin'],
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'role.required' => 'Silakan pilih peran Anda.',
        ]);

        $identifier = trim($validated['email']);

        // Cari berdasarkan email atau username.
        $user = User::query()
            ->where(function ($query) use ($identifier) {
                $query->where('email', $identifier)
                    ->orWhere('username', $identifier);
            })
            ->where('role', $validated['role'])
            ->where('aktif', true)
            ->first();

        // Periksa password.
        if (
            !$user ||
            !Hash::check($validated['password'], $user->password)
        ) {
            return back()
                ->withErrors([
                    'email' => 'Email/username, kata sandi, atau peran tidak sesuai.',
                ])
                ->withInput($request->only('email', 'role'));
        }

        // Buat sesi autentikasi.
        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        // Arahkan sesuai role yang tersimpan di database.
        return redirect()->route(
            $this->dashboardRoute($user->role)
        );
    }

    /**
     * Proses logout.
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
     * Menentukan dashboard berdasarkan role.
     */
    private function dashboardRoute(string $role): string
    {
        return match ($role) {
            'inovator' => 'inovator.dashboard',
            'verifikator' => 'verifikator.dashboard',
            'admin' => 'admin.dashboard',
            default => 'login',
        };
    }
}
