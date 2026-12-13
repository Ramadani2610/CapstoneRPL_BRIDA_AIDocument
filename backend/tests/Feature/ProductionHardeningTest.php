<?php

namespace Tests\Feature;

use App\Jobs\JalankanAnalisisAi;
use App\Models\AuditLog;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\Submission;
use App\Models\SubmissionStatusHistory;
use App\Models\User;
use App\Models\VerificatorDecision;
use App\Services\DecisionService;
use App\Services\LlmClient;
use App\Services\QueueInspectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'aktif' => true,
            'password' => bcrypt('rahasia123'),
        ], $extra));
    }

    private function buatIndikator(int $kode = 21, string $tipe = 'pdf'): Indicator
    {
        return Indicator::create([
            'kode' => $kode,
            'nama' => "Indikator #{$kode}",
            'bobot' => 3,
            'wajib' => true,
            'tipe_bukti' => $tipe,
            'dalam_scope' => true,
            'urutan' => 1,
        ]);
    }

    #[Test]
    public function upload_html_dan_pdf_palsu_ditolak_dan_file_sah_disajikan_dengan_header_aman(): void
    {
        Storage::fake('local');
        config(['filesystems.evidence_disk' => 'local']);

        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);
        $indikator = $this->buatIndikator(21, 'pdf');

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Uji Keamanan Upload',
            'opd' => 'Dinas Kominfo',
            'tahun' => 2026,
            'status' => Submission::STATUS_DRAFT,
        ]);

        // 1) File HTML ditolak di endpoint Blade.
        $htmlFile = UploadedFile::fake()->createWithContent('xss.html', '<script>alert(1)</script>');
        $this->actingAs($inovator)
            ->post(route('inovator.evidence.upload', $submission), [
                'indicator_id' => $indikator->id,
                'file' => $htmlFile,
            ])
            ->assertSessionHasErrors('file');

        // 2) File .pdf palsu dengan isi HTML/script ditolak (magic bytes mismatch).
        $fakePdf = UploadedFile::fake()->createWithContent('jahat.pdf', '<html><script>alert(1)</script></html>');
        $this->actingAs($inovator)
            ->post(route('inovator.evidence.upload', $submission), [
                'indicator_id' => $indikator->id,
                'file' => $fakePdf,
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('evidences', 0);

        // 3) PDF sah dengan header %PDF-1.4 diterima dan disimpan dengan MIME kanonik.
        $realPdf = UploadedFile::fake()->createWithContent('sah.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $this->actingAs($inovator)
            ->post(route('inovator.evidence.upload', $submission), [
                'indicator_id' => $indikator->id,
                'file' => $realPdf,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $evidence = Evidence::firstOrFail();
        $this->assertSame('application/pdf', $evidence->mime);

        // 4) Verifikator tidak boleh melihat draft sebelum diajukan.
        $this->actingAs($verifikator)
            ->get(route('verifikator.review', $submission))
            ->assertStatus(403);

        $this->actingAs($verifikator)
            ->get(route('verifikator.evidence.file', $evidence))
            ->assertStatus(403);

        // 5) Pemilik dapat membuka filenya dengan header keamanan lengkap.
        $this->actingAs($inovator)
            ->get(route('inovator.evidence.file', $evidence))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
    }

    #[Test]
    public function riwayat_inovator_dengan_status_histories_merender_200_tanpa_crash_relasi(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR, ['name' => 'Inovator Aktif']);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR, ['name' => 'Verifikator BRIDA']);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Inovasi Dengan Riwayat',
            'opd' => 'Dinas Kesehatan',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIREVISI,
            'catatan_revisi' => 'Lengkapi lampiran SK.',
        ]);

        SubmissionStatusHistory::create([
            'submission_id' => $submission->id,
            'status_lama' => Submission::STATUS_DRAFT,
            'status_baru' => Submission::STATUS_DIAJUKAN,
            'oleh_user_id' => $inovator->id,
            'catatan' => 'Pengajuan dikirim',
        ]);

        SubmissionStatusHistory::create([
            'submission_id' => $submission->id,
            'status_lama' => Submission::STATUS_DIAJUKAN,
            'status_baru' => Submission::STATUS_DIREVISI,
            'oleh_user_id' => $verifikator->id,
            'catatan' => 'Lengkapi lampiran SK.',
        ]);

        $this->actingAs($inovator)
            ->get(route('inovator.riwayat'))
            ->assertOk()
            ->assertSee('Inovasi Dengan Riwayat')
            ->assertSee('Verifikator BRIDA')
            ->assertSee('Lengkapi lampiran SK.');
    }

    #[Test]
    public function resubmit_setelah_revisi_membersihkan_catatan_revisi(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $indikator = $this->buatIndikator(21, 'pdf');
        $tier = IndicatorTier::create([
            'indicator_id' => $indikator->id,
            'tahun' => 2026,
            'bintang' => 3,
            'label' => 'Perda',
        ]);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Inovasi Perbaikan',
            'opd' => 'Dinas Kominfo',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIREVISI,
            'catatan_revisi' => 'Harap perbaiki dokumen SK.',
        ]);

        $param = $submission->parameters()->create([
            'indicator_id' => $indikator->id,
            'tier_id' => $tier->id,
            'bintang_diklaim' => 3,
        ]);

        $submission->evidences()->create([
            'indicator_id' => $indikator->id,
            'submission_parameter_id' => $param->id,
            'nama_asli' => 'sk-perbaikan.pdf',
            'path' => 'evidences/'.$submission->id.'/sk-perbaikan.pdf',
            'tipe_file' => 'pdf',
            'ukuran' => 2048,
            'status_ocr' => 'belum',
        ]);

        $this->actingAs($inovator)
            ->post(route('inovator.submit', $submission))
            ->assertRedirect(route('inovator.submit.sukses', $submission));

        $submission->refresh();
        $this->assertSame(Submission::STATUS_DIAJUKAN, $submission->status);
        $this->assertNull($submission->catatan_revisi);
    }

    #[Test]
    public function user_nonaktif_langsung_diblokir_dan_token_dicabut_saat_dinonaktifkan(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $target = $this->buatUser(User::ROLE_INOVATOR);
        $target->createToken('uji-token');

        $this->assertSame(1, $target->tokens()->count());

        // Nonaktifkan lewat web admin -> token Sanctum langsung dicabut.
        $this->actingAs($admin)
            ->post(route('admin.pengguna.toggle-status', $target->id))
            ->assertRedirect();

        $target->refresh();
        $this->assertFalse($target->aktif);
        $this->assertSame(0, $target->tokens()->count());

        // Request web dari akun yang sudah dinonaktifkan diarahkan keluar ke /login.
        $this->actingAs($target)
            ->get(route('inovator.dashboard'))
            ->assertRedirect(route('login'));
    }

    #[Test]
    public function admin_tidak_bisa_menurunkan_peran_atau_menonaktifkan_dirinya_sendiri(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN);

        // Web updatePengguna: cegah demote & nonaktif diri sendiri.
        $this->actingAs($admin)
            ->put(route('admin.pengguna.update', $admin->id), [
                'name' => $admin->name,
                'email' => $admin->email,
                'instansi' => 'BRIDA',
                'role' => User::ROLE_INOVATOR,
                'aktif' => '1',
            ])
            ->assertSessionHas('error');

        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);

        // API ubahStatus dengan angka 0 (bukan boolean false) tetap harus diblokir 422.
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/users/{$admin->id}/status", ['aktif' => 0])
            ->assertStatus(422);

        $this->assertTrue($admin->fresh()->aktif);
    }

    #[Test]
    public function hapus_pengguna_dengan_riwayat_audit_dinonaktifkan_tanpa_crash_fk(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $target = $this->buatUser(User::ROLE_INOVATOR, ['name' => "Ma'ruf O'Brien"]);

        AuditLog::create([
            'user_id' => $target->id,
            'aksi' => 'post',
            'entitas' => 'login',
            'ip' => '127.0.0.1',
        ]);

        // Halaman admin pengguna aman terhadap nama berapostrof (ter-escape rapi dan bebas single-quote @json).
        $this->actingAs($admin)
            ->get(route('admin.pengguna.index'))
            ->assertOk()
            ->assertSee("Ma'ruf O'Brien")
            ->assertDontSee("onclick='openUserFormModal", false);

        // Delete pengguna yang punya audit log -> dinonaktifkan, bukan crash 500.
        $this->actingAs($admin)
            ->delete(route('admin.pengguna.delete', $target->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'aktif' => false]);
    }

    #[Test]
    public function halaman_403_web_mengembalikan_html_bukan_json_mentah(): void
    {
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);

        $response = $this->actingAs($verifikator)->get('/admin/pengguna');

        $response->assertStatus(403);
        $response->assertSee('Akses Ditolak');
        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));
    }

    #[Test]
    public function dashboard_verifikator_menampilkan_status_sedang_direview_dan_data_inovator(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR, ['name' => 'Rahmat Inovator']);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);

        Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Aplikasi Parsial Review',
            'opd' => 'Dinas Pendidikan',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIPROSES,
            'submitted_at' => now(),
        ]);

        $this->actingAs($verifikator)
            ->get(route('verifikator.dashboard'))
            ->assertOk()
            ->assertSee('Aplikasi Parsial Review')
            ->assertSee('Sedang Direview')
            ->assertSee('data-inovator="rahmat inovator"', false);
    }

    #[Test]
    public function llm_client_retry_tetap_menyertakan_konteks_bukti_dan_mengclamp_angka(): void
    {
        config([
            'services.llm.enabled' => true,
            'services.llm.base_url' => 'http://llm.test/v1',
            'services.llm.api_key' => 'secret',
            'services.llm.model' => 'SIGAP',
        ]);

        Http::fake([
            'llm.test/*' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => 'Maaf saya tidak membalas JSON.']]]], 200)
                ->push(['choices' => [['message' => ['content' => '{"usulan_bintang":3,"keyakinan":85,"ringkasan":"Bukti valid","fakta":["SK 2026"]}']]]], 200),
        ]);

        $indikator = $this->buatIndikator(21, 'pdf');
        $hasil = app(LlmClient::class)->nilaiKesesuaian($indikator, 'Salinan SK Kepala Daerah Tahun 2026');

        // Keyakinan 85 (persen) dinormalisasi menjadi 0.85 agar tidak overflow decimal(4,3) PostgreSQL.
        $this->assertSame(3, $hasil['usulan_bintang']);
        $this->assertSame(0.85, $hasil['keyakinan']);

        // Pastikan percobaan ke-2 tetap mengirim teks bukti OCR (tidak hilang!).
        Http::assertSentCount(2);
        Http::assertSent(function (HttpRequest $req) {
            $body = $req->data();
            $userMsg = $body['messages'][1]['content'] ?? '';

            return str_contains($userMsg, 'Salinan SK Kepala Daerah Tahun 2026')
                && str_contains($userMsg, 'PERINGATAN FORMAT');
        });
    }

    #[Test]
    public function queue_inspection_ekstrak_submission_id_dari_payload_serialized_laravel(): void
    {
        $job = new JalankanAnalisisAi(77);
        $rawPayload = json_encode([
            'uuid' => (string) Str::uuid(),
            'displayName' => JalankanAnalisisAi::class,
            'data' => [
                'commandName' => JalankanAnalisisAi::class,
                'command' => serialize($job),
            ],
        ]);

        $this->assertSame(77, QueueInspectionService::ekstrakSubmissionId($rawPayload));

        // Lookup failed_jobs via UUID tidak menyebabkan cast error.
        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => $rawPayload,
            'exception' => "RuntimeException: Timeout di C:\\secret\\app.php\nStack trace...",
            'failed_at' => now(),
        ]);

        $service = app(QueueInspectionService::class);
        $baris = $service->cariFailedJob($uuid);
        $this->assertNotNull($baris);
        $this->assertSame($uuid, $baris->uuid);
        $this->assertStringNotContainsString('C:\\secret', $service->ringkasanErrorAman($baris->exception));
    }

    #[Test]
    public function decision_service_tidak_menghitung_keputusan_yatim_dari_indikator_tidak_diklaim(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);
        $ind1 = $this->buatIndikator(21, 'pdf');
        $ind2 = $this->buatIndikator(22, 'pdf');

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Uji Skor Akurat',
            'opd' => 'BRIDA',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIAJUKAN,
        ]);

        // Hanya ind1 yang diklaim aktif.
        $submission->parameters()->create([
            'indicator_id' => $ind1->id,
            'bintang_diklaim' => 2,
        ]);

        // Keputusan yatim lama untuk ind2 yang sudah tidak diklaim.
        VerificatorDecision::create([
            'submission_id' => $submission->id,
            'indicator_id' => $ind2->id,
            'bobot_saat_itu' => 3,
            'bintang_final' => 3,
            'skor' => 9.00,
            'sesuai_rekomendasi_ai' => false,
            'diputuskan_oleh' => $verifikator->id,
            'diputuskan_pada' => now(),
        ]);

        $hasil = app(DecisionService::class)->simpanKeputusan($submission, [
            ['indicator_kode' => 21, 'bintang_final' => 2],
        ], $verifikator->id);

        // Total skor harus hanya dari ind1 (bobot 3 * 2 = 6), bukan 6 + 9 = 15.
        $this->assertSame(6.0, $hasil['total']);
        $this->assertTrue($hasil['lengkap']);
    }

    #[Test]
    public function audit_log_klasifikasi_route_blade_dan_mencatat_logout(): void
    {
        $this->assertSame('pengguna', AuditLog::jenisDariPath('admin/pengguna/5'));
        $this->assertSame('indikator', AuditLog::jenisDariPath('admin/indikator/21'));

        $user = $this->buatUser(User::ROLE_INOVATOR);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'aksi' => 'post',
            'entitas' => 'logout',
        ]);
    }

    #[Test]
    public function api_admin_statistik_dan_audit_feed_aman_terhadap_parameter_ekstrem(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['inovasi', 'grafik_bulanan', 'pengguna', 'indikator']);

        // per_page negatif di-clamp ke 1, tidak meledak di DB.
        $this->actingAs($verifikator, 'sanctum')
            ->getJson('/api/audit?per_page=-5')
            ->assertOk();

        // Parameter tanggal tidak valid di log-audit ditolak 422, bukan 500.
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/log-audit?dari=bukan-tanggal')
            ->assertStatus(422);
    }

    #[Test]
    public function login_web_terproteksi_rate_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'email' => 'tidakada@brida.test',
                'password' => 'salah',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'tidakada@brida.test',
            'password' => 'salah',
        ])->assertStatus(429);
    }
}
