<?php

namespace Tests\Feature;

use App\Jobs\JalankanAnalisisAi;
use App\Models\AiAssessment;
use App\Models\AuditLog;
use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\PredicateThreshold;
use App\Models\Submission;
use App\Models\User;
use App\Services\LlmClient;
use App\Services\OcrService;
use App\Services\PhysicalGateService;
use App\Services\QueueInspectionService;
use App\Support\DatabaseProfile;
use Database\Seeders\MasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class Iid2026AndQualityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'aktif' => true,
            'password' => Hash::make('rahasia123'),
        ], $extra));
    }

    #[Test]
    public function master_seeder_memuat_rubrik_resmi_iid_2026_lengkap_dan_ambang_predikat_hingga_111(): void
    {
        $this->seed(MasterSeeder::class);

        $this->assertSame(20, Indicator::count());
        $this->assertSame(19, Indicator::dalamScope()->count());
        $this->assertSame(0, Indicator::whereNull('deskripsi')->count());

        // 20 indikator x 3 bintang = 60 tier untuk tahun 2026 (termasuk #29 Sosialisasi & #44 Video).
        $this->assertSame(60, IndicatorTier::where('tahun', 2026)->count());

        $sosialisasi = Indicator::where('kode', 29)->firstOrFail();
        $this->assertSame(3, $sosialisasi->tiers()->where('tahun', 2026)->count());

        // Cek ambang predikat 2026 termasuk batas atas 111.00 dan skor 0.00.
        $predikat = fn (float $skor) => PredicateThreshold::where('tahun', 2026)
            ->where('skor_min', '<=', $skor)
            ->where('skor_max', '>=', $skor)
            ->value('nama_predikat');

        $this->assertSame('Tidak Dapat Dinilai', $predikat(0.00));
        $this->assertSame('Kurang Inovatif', $predikat(40.00));
        $this->assertSame('Inovatif', $predikat(65.00));
        $this->assertSame('Sangat Inovatif', $predikat(65.01));
        $this->assertSame('Sangat Inovatif', $predikat(111.00));
    }

    #[Test]
    public function llm_client_menyuntikkan_rubrik_iid_dan_menjaga_blind_review(): void
    {
        $this->seed(MasterSeeder::class);

        config([
            'services.llm.enabled' => true,
            'services.llm.base_url' => 'http://llm.test/v1',
            'services.llm.api_key' => 'test',
            'services.llm.model' => 'SIGAP',
        ]);

        Http::fake([
            'llm.test/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'usulan_bintang' => 2,
                            'keyakinan' => 0.88,
                            'ringkasan' => 'Ditetapkan melalui SK Wali Kota.',
                            'fakta' => ['SK Wali Kota Makassar Nomor 12 Tahun 2026'],
                            'catatan_kesenjangan' => ['Belum berupa Perda atau Perkada untuk mencapai Bintang 3'],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $indikator = Indicator::where('kode', 21)->with('tiers')->firstOrFail();

        $hasil = app(LlmClient::class)->nilaiKesesuaian(
            $indikator,
            'Keputusan Wali Kota Makassar Nomor 12 Tahun 2026 tentang Penetapan Inovasi Daerah.',
            2026,
            [
                'judul_inovasi' => 'Lorong Wisata Digital',
                'opd_pengusul' => 'Dinas Kominfo Makassar',
                'jumlah_berkas' => 1,
                'tahun_dokumen' => [2026],
                'tipe_file' => ['pdf'],
            ],
        );

        $this->assertSame(2, $hasil['usulan_bintang']);
        $this->assertSame(0.88, $hasil['keyakinan']);
        $this->assertNotEmpty($hasil['catatan_kesenjangan']);

        Http::assertSent(function (HttpRequest $req) {
            $prompt = $req->data()['messages'][1]['content'] ?? '';

            return str_contains($prompt, 'Peraturan Daerah / Peraturan Kepala Daerah')
                && str_contains($prompt, 'SK Kepala Daerah')
                && str_contains($prompt, 'SK Kepala Perangkat Daerah')
                && str_contains($prompt, 'Nama/Judul Inovasi yang dinilai: Lorong Wisata Digital')
                && str_contains($prompt, 'Perangkat Daerah (OPD) pengusul: Dinas Kominfo Makassar')
                && str_contains($prompt, 'Tahun dokumen tercatat: 2026')
                && ! str_contains($prompt, 'bintang_diklaim');
        });
    }

    #[Test]
    public function physical_gate_memeriksa_rentang_tahun_dan_panjang_rancang_bangun(): void
    {
        $this->seed(MasterSeeder::class);
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $ind21 = Indicator::where('kode', 21)->firstOrFail();

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Uji Gate IID',
            'deskripsi' => 'Deskripsi terlalu singkat.',
            'opd' => 'BRIDA',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIAJUKAN,
        ]);

        $submission->evidences()->create([
            'indicator_id' => $ind21->id,
            'nama_asli' => 'sk-lama.pdf',
            'path' => 'evidences/1/sk-lama.pdf',
            'tipe_file' => 'pdf',
            'ukuran' => 1024,
            'tahun_dokumen' => 2022,
            'status_ocr' => 'belum',
        ]);

        $submission->load(['parameters.indicator', 'evidences.indicator']);
        $temuan = app(PhysicalGateService::class)->evaluasiSemua($submission);
        $jenisList = collect($temuan)->pluck('jenis');

        $this->assertTrue($jenisList->contains('tahun_dokumen_kedaluwarsa'));
        $this->assertTrue($jenisList->contains('rancang_bangun_pendek'));
        $this->assertTrue($jenisList->contains('wajib_kosong'));
    }

    #[Test]
    public function rerun_analisis_ai_mengarsipkan_via_is_latest_tanpa_baris_orphan(): void
    {
        config(['services.llm.enabled' => false]);
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $ind = Indicator::create([
            'kode' => 21, 'nama' => 'Regulasi', 'bobot' => 3,
            'wajib' => true, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 1,
        ]);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Uji Rerun AI',
            'opd' => 'BRIDA',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIPROSES,
        ]);
        $submission->parameters()->create(['indicator_id' => $ind->id, 'bintang_diklaim' => 3]);

        $job = new JalankanAnalisisAi($submission->id);
        $job->handle(app(PhysicalGateService::class), app(OcrService::class), app(LlmClient::class));
        $job->handle(app(PhysicalGateService::class), app(OcrService::class), app(LlmClient::class));

        // Tidak boleh ada satupun baris orphan dengan submission_id = null.
        $this->assertSame(0, AiAssessment::whereNull('submission_id')->count());
        $this->assertSame(2, AiAssessment::where('submission_id', $submission->id)->terbaru()->count());
        $this->assertSame(2, AiAssessment::where('submission_id', $submission->id)->where('is_latest', false)->count());
    }

    #[Test]
    public function dashboard_verifikator_menandai_bukti_lemah_bukan_lolos_saat_bintang_rendah(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);
        $ind = Indicator::create([
            'kode' => 21, 'nama' => 'Regulasi', 'bobot' => 3,
            'wajib' => true, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 1,
        ]);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Inovasi Bukti Lemah',
            'opd' => 'Dinas Uji',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIAJUKAN,
        ]);

        AiAssessment::create([
            'submission_id' => $submission->id,
            'indicator_id' => $ind->id,
            'mesin' => 'llm',
            'model' => 'SIGAP',
            'usulan_bintang' => 1,
            'keyakinan' => 0.96,
            'ringkasan' => 'Hanya memenuhi kriteria minimal bintang 1.',
            'is_latest' => true,
        ]);

        $this->actingAs($verifikator)
            ->get(route('verifikator.dashboard'))
            ->assertOk()
            ->assertSee('Saran AI: Bukti Lemah')
            ->assertDontSee('Saran AI: Lolos');
    }

    #[Test]
    public function submit_blade_menolak_pengajuan_tanpa_bukti_atau_indikator_wajib_kosong(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $indWajib = Indicator::create([
            'kode' => 21, 'nama' => 'Regulasi', 'bobot' => 3,
            'wajib' => true, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 1,
        ]);
        $tier = IndicatorTier::create([
            'indicator_id' => $indWajib->id, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Perda',
        ]);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Draft Tanpa Bukti',
            'opd' => 'Dinas Kominfo',
            'tahun' => 2026,
            'status' => Submission::STATUS_DRAFT,
        ]);

        $submission->parameters()->create([
            'indicator_id' => $indWajib->id,
            'tier_id' => $tier->id,
            'bintang_diklaim' => 3,
        ]);

        // Tanpa bukti -> ditolak, tetap draft.
        $this->actingAs($inovator)
            ->post(route('inovator.submit', $submission))
            ->assertRedirect(route('inovator.show', $submission))
            ->assertSessionHas('error');

        $this->assertSame(Submission::STATUS_DRAFT, $submission->fresh()->status);

        // Inovator juga bisa memperbarui info dasar draft lewat Blade.
        $this->actingAs($inovator)
            ->put(route('inovator.update', $submission), [
                'judul' => 'Draft Diperbarui',
                'opd' => 'Dinas Kominfo Makassar',
                'kategori' => 'Pelayanan Publik',
                'deskripsi' => 'Uraian rancang bangun yang diperbarui.',
            ])
            ->assertRedirect(route('inovator.show', $submission));

        $this->assertSame('Draft Diperbarui', $submission->fresh()->judul);
    }

    #[Test]
    public function verifikator_bisa_menolak_pengajuan_lewat_web_dan_api(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);

        $subWeb = Submission::create([
            'user_id' => $inovator->id, 'judul' => 'Bukan Inovasi Web', 'opd' => 'OPD A',
            'tahun' => 2026, 'status' => Submission::STATUS_DIAJUKAN,
        ]);
        $subApi = Submission::create([
            'user_id' => $inovator->id, 'judul' => 'Bukan Inovasi API', 'opd' => 'OPD B',
            'tahun' => 2026, 'status' => Submission::STATUS_DIPROSES,
        ]);

        $this->actingAs($verifikator)
            ->post(route('verifikator.tolak', $subWeb), [
                'catatan' => 'Kegiatan rutin pengadaan tanpa unsur kebaharuan sesuai pedoman IID.',
            ])
            ->assertRedirect(route('verifikator.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(Submission::STATUS_DITOLAK, $subWeb->fresh()->status);
        $this->assertNotNull($subWeb->fresh()->decided_at);

        $this->actingAs($verifikator, 'sanctum')
            ->postJson("/api/submissions/{$subApi->id}/reject", [
                'catatan' => 'Duplikat rancang bangun dari pengajuan lain.',
            ])
            ->assertOk()
            ->assertJson(['id' => $subApi->id, 'status' => Submission::STATUS_DITOLAK]);

        $this->assertSame(Submission::STATUS_DITOLAK, $subApi->fresh()->status);
    }

    #[Test]
    public function pengguna_bisa_ubah_kata_sandi_dan_admin_bisa_reset_kata_sandi(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $inovator->createToken('lama');

        // Salah kata sandi lama ditolak.
        $this->actingAs($inovator)
            ->put(route('inovator.profile.password'), [
                'current_password' => 'salah123',
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ])
            ->assertSessionHasErrorsIn('passwordUpdate', 'current_password');

        // Kata sandi lama benar -> tersimpan & token dicabut.
        $this->actingAs($inovator)
            ->put(route('inovator.profile.password'), [
                'current_password' => 'rahasia123',
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ])
            ->assertRedirect(route('inovator.profile'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandibaru123', $inovator->fresh()->password));
        $this->assertSame(0, $inovator->tokens()->count());

        // Admin reset password pengguna lain -> berhasil & mencabut token.
        $inovator->createToken('baru');
        $this->actingAs($admin)
            ->post(route('admin.pengguna.reset-password', $inovator->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse(Hash::check('sandibaru123', $inovator->fresh()->password));
        $this->assertSame(0, $inovator->tokens()->count());

        // Admin tidak bisa reset password diri sendiri lewat API admin.
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/users/{$admin->id}/reset-password")
            ->assertStatus(422);
    }

    #[Test]
    public function admin_predikat_menolak_rentang_tumpang_tindih_dan_bisa_edit_rubrik_tier(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $ind = Indicator::create([
            'kode' => 21, 'nama' => 'Regulasi', 'bobot' => 3,
            'wajib' => true, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 1,
        ]);
        $tier = IndicatorTier::create([
            'indicator_id' => $ind->id, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Label Lama',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.indikator.tier.update', ['indicator' => 21, 'tier' => $tier->id]), [
                'label' => 'Perda / Perkada Terbaru',
                'deskripsi_bukti' => 'Salinan resmi Perda.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Perda / Perkada Terbaru', $tier->fresh()->label);

        PredicateThreshold::create([
            'tahun' => 2026, 'nama_predikat' => 'Inovatif', 'skor_min' => 40.01, 'skor_max' => 65.00,
        ]);

        // Tumpang tindih di API -> 422.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/predikat', [
                'tahun' => 2026,
                'nama_predikat' => 'Tumpang Tindih',
                'skor_min' => 60.00,
                'skor_max' => 80.00,
            ])
            ->assertStatus(422);

        // Tumpang tindih di Web -> flash error.
        $this->actingAs($admin)
            ->post(route('admin.predikat.web.store'), [
                'tahun' => 2026,
                'nama_predikat' => 'Tumpang Tindih Web',
                'skor_min' => 50.00,
                'skor_max' => 70.00,
            ])
            ->assertSessionHas('error');
    }

    #[Test]
    public function queue_index_aktif_database_profile_production_dan_regresi_dom_blade(): void
    {
        Queue::fake();
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);

        $sub = Submission::create([
            'user_id' => $inovator->id, 'judul' => 'Uji Index Antrian', 'opd' => 'BRIDA',
            'tahun' => 2026, 'status' => Submission::STATUS_DIAJUKAN,
        ]);

        $queueSvc = app(QueueInspectionService::class);
        $this->assertTrue($queueSvc->dispatchAnalisisAi($sub->id));
        $this->assertArrayHasKey($sub->id, (array) Cache::get(QueueInspectionService::CACHE_ACTIVE_INDEX));

        $aktif = $queueSvc->activeAiProgress();
        $this->assertCount(1, $aktif);
        $this->assertSame($sub->id, $aktif[0]['id']);

        QueueInspectionService::tandaiSelesai($sub->id);
        $this->assertSame([], $queueSvc->activeAiProgress());

        // Guard production DatabaseProfile: mode auto tidak boleh mem-probe localhost di production.
        config(['app.env' => 'production', 'database.profile' => DatabaseProfile::AUTO]);
        $this->assertSame(DatabaseProfile::CLOUD, DatabaseProfile::requested());

        // Regresi DOM Blade: antrian-review mengikat listener ke #failed-document-list, bukan #document-list.
        $antrianHtml = $this->actingAs($verifikator)
            ->get(route('verifikator.antrian-review'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString("getElementById('failed-document-list')", $antrianHtml);
        $this->assertStringNotContainsString("getElementById('document-list')", $antrianHtml);

        // Regresi duplikasi revokeObjectURL di riwayat-audit.
        $auditHtml = $this->actingAs($verifikator)
            ->get(route('verifikator.riwayat-audit'))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($auditHtml, 'URL.revokeObjectURL(url);'));
    }

    #[Test]
    public function admin_bisa_menyalin_rubrik_ke_tahun_baru_dan_api_queue_hanya_membaca_is_latest(): void
    {
        $this->seed(MasterSeeder::class);
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);
        $inovator = $this->buatUser(User::ROLE_INOVATOR);

        // Salin rubrik 2026 -> 2027 lewat Admin Blade.
        $this->actingAs($admin)
            ->post(route('admin.indikator.salin-tahun'), [
                'tahun_sumber' => 2026,
                'tahun_tujuan' => 2027,
            ])
            ->assertRedirect(route('admin.indikator.index', ['tahun' => 2027]))
            ->assertSessionHas('success');

        $this->assertSame(60, IndicatorTier::where('tahun', 2027)->count());
        $this->assertSame(4, PredicateThreshold::where('tahun', 2027)->count());

        // Paritas API Admin\IndicatorController::update.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/indicators/21', [
                'nama' => 'Regulasi Inovasi Daerah (Diperbarui)',
                'bobot' => 3,
                'tipe_bukti' => 'gambar',
            ])
            ->assertOk();
        $this->assertSame('foto', Indicator::where('kode', 21)->value('tipe_bukti'));

        // Paritas API QueueController: mengabaikan assessment lama (is_latest=false) dan menghitung saran_ai gabungan.
        $ind21 = Indicator::where('kode', 21)->firstOrFail();
        $sub = Submission::create([
            'user_id' => $inovator->id, 'judul' => 'Uji API Queue', 'opd' => 'BRIDA',
            'tahun' => 2026, 'status' => Submission::STATUS_DIAJUKAN, 'submitted_at' => now(),
        ]);
        $sub->parameters()->create(['indicator_id' => $ind21->id, 'bintang_diklaim' => 3]);

        // Baris lama (arsip): bintang 3
        AiAssessment::create([
            'submission_id' => $sub->id, 'indicator_id' => $ind21->id,
            'mesin' => 'llm', 'model' => 'SIGAP', 'usulan_bintang' => 3, 'keyakinan' => 0.95,
            'ringkasan' => 'Versi lama', 'is_latest' => false,
        ]);
        // Baris terbaru: bintang 1 (bukti lemah)
        AiAssessment::create([
            'submission_id' => $sub->id, 'indicator_id' => $ind21->id,
            'mesin' => 'llm', 'model' => 'SIGAP', 'usulan_bintang' => 1, 'keyakinan' => 0.92,
            'ringkasan' => 'Versi terbaru', 'is_latest' => true,
        ]);

        $this->actingAs($verifikator, 'sanctum')
            ->getJson('/api/queue')
            ->assertOk()
            ->assertJsonPath('data.0.saran_ai.type', 'bukti_lemah');

        $this->actingAs($verifikator, 'sanctum')
            ->getJson("/api/queue/{$sub->id}")
            ->assertOk()
            ->assertJsonCount(1, 'per_indikator.0.usulan_ai')
            ->assertJsonPath('per_indikator.0.usulan_ai.0.ringkasan', 'Versi terbaru');
    }

    #[Test]
    public function seluruh_halaman_blade_memiliki_pasangan_tag_script_seimbang_dan_bebas_js_bocor(): void
    {
        $this->seed(MasterSeeder::class);
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);
        $inovator = $this->buatUser(User::ROLE_INOVATOR);

        $subDraft = Submission::create([
            'user_id' => $inovator->id, 'judul' => 'Draft Uji Script', 'opd' => 'BRIDA',
            'tahun' => 2026, 'status' => Submission::STATUS_DRAFT,
        ]);
        $subDiajukan = Submission::create([
            'user_id' => $inovator->id, 'judul' => 'Review Uji Script', 'opd' => 'BRIDA',
            'tahun' => 2026, 'status' => Submission::STATUS_DIAJUKAN, 'submitted_at' => now(),
        ]);

        $halamanPerUser = [
            [$admin, [
                route('admin.dashboard'),
                route('admin.indikator.index'),
                route('admin.pengguna.index'),
                route('admin.profile'),
            ]],
            [$verifikator, [
                route('verifikator.dashboard'),
                route('verifikator.antrian-review'),
                route('verifikator.gagal-diproses'),
                route('verifikator.riwayat-audit'),
                route('verifikator.review', $subDiajukan),
            ]],
            [$inovator, [
                route('inovator.dashboard'),
                route('inovator.pengajuan.baru'),
                route('inovator.show', $subDraft),
                route('inovator.riwayat'),
                route('inovator.profile'),
            ]],
        ];

        foreach ($halamanPerUser as [$user, $urls]) {
            $this->actingAs($user);
            foreach ($urls as $url) {
                $html = $this->get($url)->assertOk()->getContent();
                $openCount = preg_match_all('/<script\b[^>]*>/i', $html);
                $closeCount = preg_match_all('/<\/script>/i', $html);
                $this->assertSame(
                    $openCount,
                    $closeCount,
                    "Tag <script> tidak seimbang pada URL {$url} (open={$openCount}, close={$closeCount})."
                );
            }
        }
    }

    #[Test]
    public function catat_audit_mengabaikan_request_gagal_4xx_dan_login_gagal(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN);
        $verifikator = $this->buatUser(User::ROLE_VERIFIKATOR);

        $awal = AuditLog::count();

        // 1) Brute-force login gagal tidak boleh masuk audit_logs.
        $this->post('/login', ['email' => $admin->email, 'password' => 'salah-total']);
        $this->assertSame($awal, AuditLog::count());

        // 2) Akses terlarang 403 tidak boleh masuk audit_logs.
        $this->actingAs($verifikator)->post('/admin/pengguna', [
            'name' => 'Ilegal', 'email' => 'ilegal@uji.test', 'instansi' => 'X', 'role' => 'inovator',
        ])->assertStatus(403);
        $this->assertSame($awal, AuditLog::count());

        // 3) Validasi gagal (422 API / redirect errors Web) tidak boleh masuk audit_logs.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/predikat', ['tahun' => 2026])
            ->assertStatus(422);
        $this->assertSame($awal, AuditLog::count());
    }

    #[Test]
    public function inovator_bisa_membatalkan_pilihan_indikator_opsional_tanpa_merusak_bukti_dan_wajib_tetap_terkunci(): void
    {
        $inovator = $this->buatUser(User::ROLE_INOVATOR);
        $indWajib = Indicator::create([
            'kode' => 21, 'nama' => 'Regulasi', 'bobot' => 3,
            'wajib' => true, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 1,
        ]);
        $indOpsional = Indicator::create([
            'kode' => 22, 'nama' => 'SDM Inovasi', 'bobot' => 2,
            'wajib' => false, 'tipe_bukti' => 'pdf', 'dalam_scope' => true, 'urutan' => 2,
        ]);
        $tierWajib = IndicatorTier::create([
            'indicator_id' => $indWajib->id, 'tahun' => 2026, 'bintang' => 3, 'label' => 'Perda',
        ]);
        $tierOpsional = IndicatorTier::create([
            'indicator_id' => $indOpsional->id, 'tahun' => 2026, 'bintang' => 2, 'label' => '11-30 SDM',
        ]);

        $sub = Submission::create([
            'user_id' => $inovator->id, 'judul' => 'Uji Batal Klaim', 'opd' => 'BRIDA',
            'tahun' => 2026, 'status' => Submission::STATUS_DRAFT,
        ]);

        $paramWajib = $sub->parameters()->create([
            'indicator_id' => $indWajib->id, 'tier_id' => $tierWajib->id, 'bintang_diklaim' => 3,
        ]);
        $paramOps = $sub->parameters()->create([
            'indicator_id' => $indOpsional->id, 'tier_id' => $tierOpsional->id, 'bintang_diklaim' => 2,
        ]);

        // Tautkan bukti ke parameter opsional untuk menguji nullOnDelete & pelepasan FK.
        $evOps = $sub->evidences()->create([
            'indicator_id' => $indOpsional->id,
            'submission_parameter_id' => $paramOps->id,
            'nama_asli' => 'sdm.pdf',
            'path' => 'evidences/'.$sub->id.'/sdm.pdf',
            'tipe_file' => 'pdf',
            'ukuran' => 1024,
            'status_ocr' => 'belum',
        ]);

        // Indikator wajib ditolak jika coba dibatalkan.
        $this->actingAs($inovator)
            ->delete(route('inovator.parameter.hapus', [$sub, $indWajib]))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('submission_parameters', ['id' => $paramWajib->id]);

        // Indikator opsional berhasil dibatalkan tanpa FK constraint crash; bukti tetap aman dengan submission_parameter_id = null.
        $this->actingAs($inovator)
            ->delete(route('inovator.parameter.hapus', [$sub, $indOpsional]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('submission_parameters', ['id' => $paramOps->id]);
        $this->assertNull($evOps->fresh()->submission_parameter_id);
    }
}
