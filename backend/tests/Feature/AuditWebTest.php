<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuditWebTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function aksi_admin_lewat_blade_tercatat_di_audit_logs(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $target = User::factory()->create(['aktif' => true]);

        $this->actingAs($admin)->post("/admin/pengguna/{$target->id}/toggle-status");

        $log = AuditLog::where('user_id', $admin->id)->latest('id')->first();

        $this->assertNotNull($log, 'Aksi web harus menghasilkan baris audit.');
        $this->assertSame('post', $log->aksi);
        $this->assertSame($target->id, $log->entitas_id);
    }

    #[Test]
    public function request_get_tidak_dicatat(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $sebelum = AuditLog::count();

        $this->actingAs($admin)->get('/admin/pengguna');

        $this->assertSame($sebelum, AuditLog::count());
    }
}
