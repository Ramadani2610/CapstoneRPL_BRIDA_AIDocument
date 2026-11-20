<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->tujuan(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $kredensial['email'])->first();

        if ($user !== null && ! $user->aktif) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini dinonaktifkan. Hubungi admin BRIDA.',
            ]);
        }

        if (! Auth::attempt($kredensial, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $user->forceFill(['login_terakhir' => now()])->save();

        return redirect()->intended($this->tujuan($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function tujuan(?User $user): string
    {
        return match ($user?->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_VERIFIKATOR => route('verifikator.dashboard'),
            User::ROLE_INOVATOR => route('inovator.index'),
            default => route('login'),
        };
    }
}
