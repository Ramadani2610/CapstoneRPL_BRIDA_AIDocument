<?php

namespace Tests\Feature;

use App\Models\Indicator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'admin@uji.test',
            'password' => bcrypt('rahasia123'),
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);
    }

    #[Test]
    public function dashboard_menampilkan_hitungan_pengguna_dari_database(): void
    {
        $admin = $this->admin();
        User::factory()->count(3)->create(['role' => User::ROLE_INOVATOR]);
        User::factory()->count(2)->create(['role' => User::ROLE_VERIFIKATOR]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('ringkasan_pengguna', function (array $r) use ($admin) {
                return $r['total'] === 6
                    && $r['breakdown']->firstWhere('peran', 'Inovator')['jumlah'] === 3
                    && $r['breakdown']->firstWhere('peran', 'Admin')['jumlah'] === 1;
            });
    }

    #[Test]
    public function halaman_indikator_memakai_tabel_indicators(): void
    {
        $admin = $this->admin();

        Indicator::create([
            'kode' => 21,
            'nama' => 'Regulasi Inovasi Daerah',
            'bobot' => 3,
            'wajib' => true,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 1,
        ]);

        $this->actingAs($admin)
            ->get('/admin/indikator')
            ->assertOk()
            ->assertViewHas('indikators', fn ($daftar) => $daftar->count() === 1
                && $daftar->first()->nama === 'Regulasi Inovasi Daerah');
    }

    #[Test]
    public function halaman_pengguna_memakai_tabel_users(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Nayla FE', 'role' => User::ROLE_INOVATOR]);

        $this->actingAs($admin)
            ->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Nayla FE')
            ->assertViewHas('count_per_role', fn (array $c) => $c['semua'] === 2);
    }

    #[Test]
    public function tambah_pengguna_benar_benar_menulis_ke_database(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/pengguna', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@uji.test',
            'instansi' => 'Dinas Kominfo',
            'role' => User::ROLE_INOVATOR,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'baru@uji.test',
            'role' => User::ROLE_INOVATOR,
            'aktif' => true,
        ]);
    }

    #[Test]
    public function update_pengguna_menyimpan_perubahan(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role' => User::ROLE_INOVATOR, 'name' => 'Lama']);

        $this->actingAs($admin)->put("/admin/pengguna/{$target->id}", [
            'name' => 'Baru',
            'email' => $target->email,
            'instansi' => 'BAPPEDA',
            'role' => User::ROLE_VERIFIKATOR,
        ])->assertRedirect();

        $this->assertSame('Baru', $target->fresh()->name);
        $this->assertSame(User::ROLE_VERIFIKATOR, $target->fresh()->role);
    }

    #[Test]
    public function toggle_status_membalik_nilai_aktif(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['aktif' => true]);

        $this->actingAs($admin)->post("/admin/pengguna/{$target->id}/toggle-status");

        $this->assertFalse($target->fresh()->aktif);
    }

    #[Test]
    public function admin_tidak_bisa_menghapus_dirinya_sendiri(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->delete("/admin/pengguna/{$admin->id}");

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    #[Test]
    public function hapus_pengguna_menghilangkan_baris(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create();

        $this->actingAs($admin)->delete("/admin/pengguna/{$target->id}");

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }
}
