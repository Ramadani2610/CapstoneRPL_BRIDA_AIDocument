<?php

namespace App\Http\Controllers\Inovator;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('inovator.profile', compact('user'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $oldPhoto = $user->profile_photo_path;
        $newPhoto = $request->hasFile('profile_photo')
            ? $request->file('profile_photo')->store('profile-photos', 'public')
            : null;

        $emailChanged = $user->email !== $validated['email'];
        unset($validated['profile_photo']);

        $user->fill($validated);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($newPhoto !== null) {
            $user->profile_photo_path = $newPhoto;
        }

        $user->save();

        if ($newPhoto !== null && $oldPhoto !== null) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()
            ->route($this->ruteProfil($request))
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $user->tokens()->delete();
        $request->session()->regenerateToken();

        return redirect()
            ->route($this->ruteProfil($request))
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    private function ruteProfil(Request $request): string
    {
        return match (true) {
            $request->routeIs('admin.*') => 'admin.profile',
            $request->routeIs('verifikator.*') => 'verifikator.profile',
            default => 'inovator.profile',
        };
    }
}
