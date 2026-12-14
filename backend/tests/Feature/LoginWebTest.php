<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LoginWebTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, bool $aktif = true): User
    {
        return User::factory()->create([
            'email' => "{$role}@uji.test",
            'password' => bcrypt('rahasia123'),
            'role' => $role,
            'aktif' => $aktif,
        ]);
    }

    #[Test]
    public function tamu_diarahkan_ke_login(): void
    {
        $this->get('/verifikator/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    #[Test]
    public function verifikator_masuk_ke_dashboard_verifikator(): void
    {
        $this->user(User::ROLE_VERIFIKATOR);

        $this->post('/login', [
            'email' => 'verifikator@uji.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('verifikator.dashboard'));

        $this->assertAuthenticated();
    }

    #[Test]
    public function admin_masuk_ke_dashboard_admin(): void
    {
        $this->user(User::ROLE_ADMIN);

        $this->post('/login', [
            'email' => 'admin@uji.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    #[Test]
    public function password_salah_ditolak(): void
    {
        $this->user(User::ROLE_ADMIN);

        $this->post('/login', [
            'email' => 'admin@uji.test',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function akun_nonaktif_ditolak(): void
    {
        $this->user(User::ROLE_ADMIN, aktif: false);

        $this->post('/login', [
            'email' => 'admin@uji.test',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function verifikator_tidak_boleh_buka_halaman_admin(): void
    {
        $verifikator = $this->user(User::ROLE_VERIFIKATOR);

        $this->actingAs($verifikator)
            ->get('/admin/pengguna')
            ->assertStatus(403);
    }

    #[Test]
    public function admin_boleh_menggunakan_fitur_verifikator(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin);

        $this->get('/verifikator/dashboard')->assertOk();
        $this->get('/verifikator/antrian-review')->assertOk();
        $this->get('/verifikator/gagal-diproses')->assertOk();
        $this->get('/verifikator/riwayat-audit')->assertOk();
    }

    #[Test]
    public function login_terakhir_diperbarui(): void
    {
        $user = $this->user(User::ROLE_VERIFIKATOR);

        $this->assertNull($user->login_terakhir);

        $this->post('/login', [
            'email' => 'verifikator@uji.test',
            'password' => 'rahasia123',
        ]);

        $this->assertNotNull($user->fresh()->login_terakhir);
    }

    #[Test]
    public function logout_mengakhiri_sesi(): void
    {
        $user = $this->user(User::ROLE_VERIFIKATOR);

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    #[Test]
    public function halaman_login_mengirim_header_no_store_dan_tidak_menampilkan_opsi_role(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertDontSee('name="role"', false)
            ->assertDontSee('role-option', false);

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    #[Test]
    public function token_csrf_kedaluwarsa_di_login_redirect_halus_bukan_halaman_419(): void
    {
        $this->user(User::ROLE_ADMIN);

        $this->withMiddleware(ValidateCsrfToken::class)
            ->post('/login', [
                '_token' => 'token-basi-tidak-valid',
                'email' => 'admin@uji.test',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }
}
