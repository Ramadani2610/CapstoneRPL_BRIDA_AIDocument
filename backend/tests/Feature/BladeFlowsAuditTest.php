<?php

namespace Tests\Feature;

use App\Models\AiAssessment;
use App\Models\Indicator;
use App\Models\Submission;
use App\Models\User;
use App\Services\LlmClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BladeFlowsAuditTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'aktif' => true,
            'password' => bcrypt('rahasia123'),
        ], $extra));
    }

    #[Test]
    public function semua_halaman_blade_inovator_merender_200_dan_bebas_dummy(): void
    {
        $inovator = $this->user(User::ROLE_INOVATOR, ['name' => 'Siti Inovator']);
        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Sistem Uji Nyata',
            'opd' => 'Dinas Kominfo',
            'tahun' => 2026,
            'status' => Submission::STATUS_DRAFT,
        ]);

        $this->actingAs($inovator);

        $this->get(route('inovator.dashboard'))
            ->assertOk()
            ->assertSee('Sistem Uji Nyata')
            ->assertDontSee('Lorong Wisata Digital Makassar');

        $this->get(route('inovator.index'))->assertOk();
        $this->get(route('inovator.pengajuan.baru'))->assertOk();
        $this->get(route('inovator.create'))->assertOk();
        $this->get(route('inovator.show', $submission))->assertOk();

        $this->get(route('inovator.riwayat'))
            ->assertOk()
            ->assertSee('Sistem Uji Nyata')
            ->assertDontSee('Andi Pratama');

        // /inovator/profil harus tidak tertelan wildcard /{submission}
        $this->get(route('inovator.profile'))
            ->assertOk()
            ->assertSee('Profil Inovator')
            ->assertDontSee('{{ $roleLabel }}');
    }

    #[Test]
    public function inovator_bisa_buat_dan_hapus_draft_lewat_flow_baru(): void
    {
        $inovator = $this->user(User::ROLE_INOVATOR);
        $this->actingAs($inovator);

        $response = $this->post(route('inovator.pengajuan.store'), [
            'judul' => 'Inovasi Pelayanan Publik Baru',
            'kategori' => 'Pelayanan Publik',
            'opd' => 'Dinas Kesehatan',
            'tahun' => 2026,
            'deskripsi' => 'Deskripsi singkat inovasi.',
        ]);

        $submission = Submission::where('judul', 'Inovasi Pelayanan Publik Baru')->firstOrFail();
        $response->assertRedirect(route('inovator.show', $submission));

        $this->delete(route('inovator.destroy', $submission))
            ->assertRedirect(route('inovator.dashboard'));

        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
    }

    #[Test]
    public function semua_halaman_blade_admin_dan_verifikator_merender_200(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $verifikator = $this->user(User::ROLE_VERIFIKATOR);

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('verifikator.riwayat-audit'))
            ->assertSee('action="'.route('logout').'"', false);

        $this->get(route('admin.indikator.index'))->assertOk();
        $this->get(route('admin.pengguna.index'))->assertOk();
        $this->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('Profil Admin')
            ->assertDontSee('{{ $roleLabel }}');

        $this->actingAs($verifikator);
        $this->get(route('verifikator.dashboard'))->assertOk();
        $this->get(route('verifikator.antrian-review'))->assertOk();
        $this->get(route('verifikator.gagal-diproses'))->assertOk();
        $this->get(route('verifikator.riwayat-audit'))->assertOk();
        $this->get(route('verifikator.profile'))
            ->assertOk()
            ->assertSee('Profil Verifikator');
    }

    #[Test]
    public function admin_bisa_mengedit_indikator_dan_menonaktifkan_pengguna_lewat_form(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $indikator = Indicator::create([
            'kode' => 21,
            'nama' => 'Regulasi Lama',
            'bobot' => 3,
            'wajib' => true,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 1,
        ]);
        $targetUser = $this->user(User::ROLE_INOVATOR, ['aktif' => true]);

        $this->actingAs($admin);

        $this->put(route('admin.indikator.update', $indikator), [
            'nama' => 'Regulasi Diperbarui',
            'deskripsi' => 'Deskripsi baru',
            'bobot' => 4,
            'tipe_bukti' => 'pdf_atau_gambar',
            'wajib' => '0',
            'dalam_scope' => '0',
        ])->assertRedirect();

        $indikator->refresh();
        $this->assertSame('Regulasi Diperbarui', $indikator->nama);
        $this->assertSame(4, $indikator->bobot);
        $this->assertFalse($indikator->wajib);
        $this->assertFalse($indikator->dalam_scope);

        $this->put(route('admin.pengguna.update', $targetUser->id), [
            'name' => $targetUser->name,
            'email' => $targetUser->email,
            'instansi' => $targetUser->instansi ?? 'BRIDA',
            'role' => User::ROLE_INOVATOR,
            'aktif' => '0',
        ])->assertRedirect();

        $this->assertFalse($targetUser->fresh()->aktif);
    }

    #[Test]
    public function halaman_login_mendukung_input_username_dan_role_hidden(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="role"', false)
            ->assertSee('type="text"', false);

        $user = $this->user(User::ROLE_INOVATOR, ['username' => 'siti_kominfo']);

        $this->post(route('login.attempt'), [
            'email' => 'siti_kominfo',
            'password' => 'rahasia123',
            'role' => User::ROLE_INOVATOR,
        ])->assertRedirect(route('inovator.index'));

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function antrian_review_menampilkan_progres_ai_dan_endpoint_polling(): void
    {
        $inovator = $this->user(User::ROLE_INOVATOR);
        $verifikator = $this->user(User::ROLE_VERIFIKATOR);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Inovasi Sedang Dianalisis LLM',
            'opd' => 'Dinas Pendidikan',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIAJUKAN,
        ]);

        Cache::put('analisis_ai:'.$submission->id, true, now()->addMinutes(5));
        Cache::put('analisis_ai_progress:'.$submission->id, [
            'tahap' => 'Analisis LLM',
            'detail' => 'Menilai indikator 3/19: #23 Regulasi',
            'persen' => 53,
        ], now()->addMinutes(5));

        $this->actingAs($verifikator);

        $this->get(route('verifikator.antrian-review'))
            ->assertOk()
            ->assertSee('Inovasi Sedang Dianalisis LLM')
            ->assertSee('Analisis LLM');

        $this->getJson(route('verifikator.antrian-review.ai-progress'))
            ->assertOk()
            ->assertJsonPath('jobs.0.id', $submission->id)
            ->assertJsonPath('jobs.0.tahap', 'Analisis LLM')
            ->assertJsonPath('jobs.0.persen', 53);
    }

    #[Test]
    public function dashboard_verifikator_menghitung_ratarata_keyakinan_bukan_baris_terakhir_gagal(): void
    {
        $inovator = $this->user(User::ROLE_INOVATOR);
        $verifikator = $this->user(User::ROLE_VERIFIKATOR);
        $ind1 = Indicator::create([
            'kode' => 21, 'nama' => 'Indikator Satu', 'bobot' => 3,
            'wajib' => true, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 1,
        ]);
        $ind2 = Indicator::create([
            'kode' => 22, 'nama' => 'Indikator Dua', 'bobot' => 2,
            'wajib' => false, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 2,
        ]);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Inovasi Uji Rata-Rata',
            'opd' => 'Dinas Pendidikan',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIAJUKAN,
        ]);

        AiAssessment::create([
            'submission_id' => $submission->id,
            'indicator_id' => $ind1->id,
            'mesin' => 'llm',
            'model' => 'SIGAP',
            'usulan_bintang' => 3,
            'keyakinan' => 0.95,
            'ringkasan' => 'Bagus',
        ]);

        AiAssessment::create([
            'submission_id' => $submission->id,
            'indicator_id' => $ind2->id,
            'mesin' => 'llm',
            'model' => 'SIGAP',
            'usulan_bintang' => null,
            'keyakinan' => null,
            'ringkasan' => 'LLM error: HTTP 503',
        ]);

        $this->actingAs($verifikator)
            ->get(route('verifikator.dashboard'))
            ->assertOk()
            ->assertSee('95%')
            ->assertSee('Saran AI: Lolos');
    }

    #[Test]
    public function llm_client_melakukan_retry_saat_http_503(): void
    {
        config([
            'services.llm.enabled' => true,
            'services.llm.base_url' => 'http://localhost:20128/v1',
            'services.llm.api_key' => 'test-key',
            'services.llm.model' => 'SIGAP',
        ]);

        Http::fake([
            'localhost:20128/v1/chat/completions' => Http::sequence()
                ->push(['error' => 'unavailable'], 503)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => '{"usulan_bintang":3,"keyakinan":0.9,"ringkasan":"Lengkap","fakta":["SK ada"]}',
                        ],
                    ]],
                ], 200),
        ]);

        $indikator = Indicator::create([
            'kode' => 21, 'nama' => 'Regulasi', 'bobot' => 3,
            'wajib' => true, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 1,
        ]);

        $hasil = app(LlmClient::class)->nilaiKesesuaian($indikator, 'Isi SK lengkap.');

        $this->assertSame(3, $hasil['usulan_bintang']);
        $this->assertSame(0.9, $hasil['keyakinan']);
        Http::assertSentCount(2);
    }

    #[Test]
    public function halaman_submit_pengajuan_terkirim_menampilkan_tampilan_sukses_bukan_403(): void
    {
        $inovator = $this->user(User::ROLE_INOVATOR);
        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Inovasi Sudah Dikirim',
            'opd' => 'Dinas Pendidikan',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIAJUKAN,
            'submitted_at' => now(),
        ]);

        $this->actingAs($inovator);

        $this->get(route('inovator.submit.sukses', $submission))
            ->assertOk()
            ->assertSee('Pengajuan Berhasil Dikirim!')
            ->assertSee('Inovasi Sudah Dikirim');

        $this->post(route('inovator.submit', $submission))
            ->assertRedirect(route('inovator.submit.sukses', $submission));
    }
}
