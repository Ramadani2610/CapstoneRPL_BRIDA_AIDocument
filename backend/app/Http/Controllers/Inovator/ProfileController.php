<?php

namespace App\Http\Controllers\Inovator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('inovator.profile', compact('user'));
    }

   
public function update(Request $request)
{
    $user = $request->user();

    $validated = $request->validate([

        'name' => ['required', 'string', 'max:255'],

        'email' => [
            'required',
            'email',
            'max:255',
            Rule::unique('users', 'email')->ignore($user->id),
        ],

        'phone' => ['nullable', 'string', 'max:30'],

        'jabatan' => ['nullable', 'string', 'max:150'],

        'nip' => ['nullable', 'string', 'max:40'],

        'profile_photo' => [
            'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:2048',
        ],

    ]);

    $oldPhoto = $user->profile_photo_path;
    $newPhoto = null;

    // Upload foto jika ada foto baru
    if ($request->hasFile('profile_photo')) {

        $newPhoto = $request->file('profile_photo')
            ->store('profile-photos', 'public');

    }

    // Periksa apakah email berubah
    $emailChanged = $user->email !== $validated['email'];

    // Perbarui data pribadi
    unset($validated['profile_photo']);
    $user->fill($validated);

    // Jika email berubah, reset status verifikasi
    if ($emailChanged) {
        $user->email_verified_at = null;
    }

    // Perbarui lokasi foto
    if ($newPhoto) {
        $user->profile_photo_path = $newPhoto;
    }

    // Simpan perubahan
    $user->save();

    // Hapus foto lama setelah penyimpanan berhasil
    if ($newPhoto && $oldPhoto) {
        Storage::disk('public')->delete($oldPhoto);
    }

    // Tentukan halaman profil berdasarkan role
    if ($request->routeIs('admin.profile.update')) {

        $route = 'admin.profile';

    } elseif ($request->routeIs('verifikator.profile.update')) {

        $route = 'verifikator.profile';

    } else {

        $route = 'inovator.profile';

    }

    return redirect()
        ->route($route)
        ->with('success', 'Profil berhasil diperbarui.');
}
}