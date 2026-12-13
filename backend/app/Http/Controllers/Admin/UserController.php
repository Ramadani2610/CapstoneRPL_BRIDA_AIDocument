<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** User accounts (admin). Passwords are hashed, never returned. */
class UserController extends Controller
{
    public function __construct(private AdminManagementService $adminService) {}

    /**
     * GET /api/admin/users — role: admin
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->orderBy('name');

        if ($request->filled('q')) {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower((string) $request->query('q')));
            $like = "%{$q}%";
            $query->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(instansi, \'\')) LIKE ?', [$like]));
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
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['inovator', 'verifikator', 'admin'])],
            'instansi' => ['required', 'string', 'max:255'],
        ]);

        $plainPassword = $data['password'] ?? Str::password(12);
        $user = User::create([
            ...$data,
            'password' => Hash::make($plainPassword),
            'aktif' => true,
        ]);

        $payload = ['id' => $user->id, 'name' => $user->name, 'role' => $user->role];
        if (! isset($data['password'])) {
            $payload['temporary_password'] = $plainPassword;
        }

        return response()->json($payload, 201);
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

        abort_if(
            $user->id === $request->user()->id && isset($data['role']) && $data['role'] !== User::ROLE_ADMIN,
            422,
            'Tidak dapat menurunkan peran akun sendiri.'
        );

        $user->update($data);

        return response()->json(['id' => $user->id, 'role' => $user->role]);
    }

    /**
     * PATCH /api/admin/users/{user}/status — role: admin
     */
    public function ubahStatus(Request $request, User $user): JsonResponse
    {
        $request->validate(['aktif' => ['required', 'boolean']]);
        $aktifBaru = $request->boolean('aktif');

        abort_if($user->id === $request->user()->id && ! $aktifBaru, 422, 'Tidak dapat menonaktifkan akun sendiri.');

        $user->update(['aktif' => $aktifBaru]);

        if (! $aktifBaru) {
            $user->cabutSemuaSesi();
        }

        return response()->json(['id' => $user->id, 'aktif' => $user->aktif]);
    }

    /**
     * POST /api/admin/users/{user}/reset-password — role: admin.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat mereset kata sandi akun sendiri melalui endpoint ini.');

        $temporaryPassword = $this->adminService->resetKataSandi($user);

        return response()->json([
            'id' => $user->id,
            'temporary_password' => $temporaryPassword,
            'message' => 'Kata sandi pengguna berhasil direset dan sesi aktif telah dicabut.',
        ]);
    }

    /**
     * DELETE /api/admin/users/{user} — role: admin.
     *
     * An account with history (submissions/decisions/audit) is deactivated instead of
     * deleted, so the audit trail stays intact.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat menghapus akun sendiri.');

        if ($this->adminService->hapusAtauNonaktifkanPengguna($user)) {
            return response()->json([
                'message' => 'Pengguna memiliki riwayat aktivitas — akun dinonaktifkan, tidak dihapus.',
                'id' => $user->id,
                'aktif' => false,
            ]);
        }

        return response()->json(null, 204);
    }
}
