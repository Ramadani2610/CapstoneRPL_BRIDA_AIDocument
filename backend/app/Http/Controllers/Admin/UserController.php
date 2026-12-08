<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** User accounts (admin). Passwords are hashed, never returned. */
class UserController extends Controller
{
    /**
     * GET /api/admin/users — role: admin
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->orderBy('name');

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('name', 'ilike', "%{$q}%")
                ->orWhere('email', 'ilike', "%{$q}%")
                ->orWhere('instansi', 'ilike', "%{$q}%"));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        if ($request->filled('status')) {
            $query->where('aktif', $request->query('status') === 'aktif');
        }

        $data = $query->paginate(15)->through(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'instansi' => $u->instansi,
            'aktif' => $u->aktif,
            'login_terakhir' => $u->login_terakhir?->toISOString(),
        ]);

        return response()->json($data);
    }

    /**
     * POST /api/admin/users — role: admin
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['inovator', 'verifikator', 'admin'])],
            'instansi' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::create([...$data, 'aktif' => true]);

        return response()->json(['id' => $user->id, 'name' => $user->name, 'role' => $user->role], 201);
    }

    /**
     * GET /api/admin/users/{user} — role: admin
     */
    public function show(Request $request, User $user): JsonResponse
    {
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'instansi' => $user->instansi,
            'aktif' => $user->aktif,
            'login_terakhir' => $user->login_terakhir?->toISOString(),
        ]);
    }

    /**
     * PUT /api/admin/users/{user} — role: admin
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'role' => ['sometimes', Rule::in(['inovator', 'verifikator', 'admin'])],
            'instansi' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update($data);

        return response()->json(['id' => $user->id, 'role' => $user->role]);
    }

    /**
     * PATCH /api/admin/users/{user}/status — role: admin
     */
    public function ubahStatus(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['aktif' => ['required', 'boolean']]);

        abort_if($user->id === $request->user()->id && $data['aktif'] === false, 422, 'Tidak dapat menonaktifkan akun sendiri.');

        $user->update(['aktif' => $data['aktif']]);

        return response()->json(['id' => $user->id, 'aktif' => $user->aktif]);
    }

    /**
     * DELETE /api/admin/users/{user} — role: admin.
     *
     * An account with history (submissions/decisions) is deactivated instead of
     * deleted, so the audit trail stays intact.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat menghapus akun sendiri.');

        $punyaRiwayat = $user->submissions()->exists() || $user->decisions()->exists();
        if ($punyaRiwayat) {
            $user->update(['aktif' => false]);

            return response()->json([
                'message' => 'Pengguna memiliki riwayat pengajuan/keputusan — akun dinonaktifkan, tidak dihapus.',
                'id' => $user->id,
                'aktif' => false,
            ]);
        }

        $user->delete();

        return response()->json(null, 204);
    }
}
