<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Full page renders, not just controller returns: these catch Blade errors
 * (missing routes, undefined variables) that a status-code assertion misses.
 */
class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
    }

    private function verifikator(): User
    {
        return User::factory()->create(['role' => User::ROLE_VERIFIKATOR, 'aktif' => true]);
    }

    #[Test]
    public function admin_sidebar_renders_without_undefined_routes(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Manajemen Pengguna');
        $response->assertSee('Antrian Review');
        $response->assertDontSee('Halaman milik tim Verifikator');
    }

    #[Test]
    public function topbar_shows_the_signed_in_role_and_initials(): void
    {
        $admin = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Administrator');
        $response->assertSee('BS');
        $response->assertDontSee('NH');
    }

    #[Test]
    public function admin_can_open_every_verifikator_page(): void
    {
        $this->actingAs($this->admin());

        foreach ([
            '/verifikator/dashboard',
            '/verifikator/antrian-review',
            '/verifikator/gagal-diproses',
            '/verifikator/riwayat-audit',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    #[Test]
    public function verifikator_still_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->verifikator())
            ->get('/admin/pengguna')
            ->assertStatus(403);
    }

    #[Test]
    public function login_page_renders(): void
    {
        $this->get('/login')->assertOk();
    }
}
