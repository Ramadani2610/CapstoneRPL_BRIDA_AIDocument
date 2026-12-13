<?php

namespace Tests\Feature;

use App\Jobs\JalankanAnalisisAi;
use App\Models\AiAssessment;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\PredicateThreshold;
use App\Models\Submission;
use App\Models\SubmissionStatusHistory;
use App\Models\User;
use App\Models\VerificatorDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Aksi verifikator lewat Blade (sesi web), bukan API:
 * halaman review, run-ai, simpan keputusan, minta revisi, retry job,
 * dan unduh bukti.
 */
class VerifikatorReviewWebTest extends TestCase
{
    use RefreshDatabase;

    private function verifikator(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_VERIFIKATOR,
            'aktif' => true,
        ]);
    }

    private function indicatorKode(int $kode): Indicator
    {
        return Indicator::where('kode', $kode)->firstOrFail();
    }

    /** Pengajuan "diproses" dengan 2 indikator terklaim + 1 bukti. */
    private function pengajuan(int $bobotKedua = 2): Submission
    {
        $inovator = User::factory()->create(['role' => User::ROLE_INOVATOR]);

        $submission = Submission::create([
            'user_id' => $inovator->id,
            'judul' => 'Inovasi Uji Review',
            'deskripsi' => 'Deskripsi inovasi uji.',
            'opd' => 'Dinas Uji',
            'kategori' => 'Pelayanan Publik',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIPROSES,
            'submitted_at' => now(),
        ]);

        $satu = Indicator::firstOrCreate(['kode' => 21], [
            'nama' => 'Kematangan',
            'bobot' => 3,
            'wajib' => true,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 1,
        ]);

        $dua = Indicator::firstOrCreate(['kode' => 22], [
            'nama' => 'Dampak',
            'bobot' => $bobotKedua,
            'wajib' => false,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 2,
        ]);

        $submission->parameters()->create(['indicator_id' => $satu->id, 'bintang_diklaim' => 3]);
        $submission->parameters()->create(['indicator_id' => $dua->id, 'bintang_diklaim' => 2]);

        $submission->evidences()->create([
            'indicator_id' => $satu->id,
            'nama_asli' => 'bukti.pdf',
            'path' => 'evidences/'.$submission->id.'/bukti.pdf',
            'tipe_file' => 'pdf',
            'ukuran' => 2048,
            'teks_ocr' => 'Dokumen lengkap.',
            'status_ocr' => 'berhasil',
        ]);

        AiAssessment::create([
            'submission_id' => $submission->id,
            'indicator_id' => $satu->id,
            'mesin' => 'llm',
            'model' => 'uji',
            'versi_prompt' => 'v1',
            'usulan_bintang' => 3,
            'keyakinan' => 0.91,
            'ringkasan' => 'Bukti kuat.',
        ]);

        return $submission->fresh();
    }

    #[Test]
    public function halaman_review_menampilkan_data_nyata(): void
    {
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->get(route('verifikator.review', ['submission' => $submission->id]))
            ->assertOk()
            ->assertSee('Inovasi Uji Review')
            ->assertSee('Kematangan')
            ->assertSee('Bukti kuat.')
            ->assertSee('bukti.pdf')
            ->assertSee('Simpan Keputusan');
    }

    #[Test]
    public function run_ai_mendispatch_job_dan_menyalakan_flag(): void
    {
        Queue::fake();
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.review.run-ai', ['submission' => $submission->id]))
            ->assertRedirect(route('verifikator.antrian-review'))
            ->assertSessionHas('success');

        Queue::assertPushed(JalankanAnalisisAi::class);
        $this->assertTrue(Cache::has('analisis_ai:'.$submission->id));
    }

    #[Test]
    public function run_ai_ditolak_untuk_status_final(): void
    {
        Queue::fake();
        $submission = $this->pengajuan();
        $submission->update(['status' => Submission::STATUS_DITERIMA]);

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.review.run-ai', ['submission' => $submission->id]))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    #[Test]
    public function keputusan_sebagian_menyimpan_skor_dan_status_tetap_diproses(): void
    {
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 21, 'bintang_final' => 3, 'catatan' => 'Bukti memadai.'],
                ],
            ])
            ->assertRedirect(route('verifikator.review', ['submission' => $submission->id]))
            ->assertSessionHas('success');

        $submission->refresh();

        $this->assertSame(Submission::STATUS_DIPROSES, $submission->status);
        $this->assertSame('9.00', (string) $submission->total_skor);
        $this->assertDatabaseHas('verificator_decisions', [
            'submission_id' => $submission->id,
            'bintang_final' => 3,
            'skor' => 9,
        ]);
        $this->assertTrue((bool) VerificatorDecision::first()->sesuai_rekomendasi_ai);
    }

    #[Test]
    public function keputusan_dari_form_web_string_membandingkan_usulan_ai_benar(): void
    {
        // Form HTML mengirim angka sebagai string ("3"), bukan int. Regresi:
        // sebelum fix, perbandingan ketat === membuat sesuai_AI selalu salah.
        $submission = $this->pengajuan(); // usulan AI indikator 21 = 3 bintang

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => '21', 'bintang_final' => '3', 'catatan' => 'Sesuai AI.'],
                ],
            ])
            ->assertRedirect(route('verifikator.review', ['submission' => $submission->id]))
            ->assertSessionHas('success');

        $this->assertTrue((bool) VerificatorDecision::first()->sesuai_rekomendasi_ai);
        $this->assertSame(3, (int) VerificatorDecision::first()->bintang_final);
    }

    #[Test]
    public function keputusan_berbeda_dari_usulan_ai_ditandai_tidak_sesuai(): void
    {
        $submission = $this->pengajuan(); // usulan AI indikator 21 = 3 bintang

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => '21', 'bintang_final' => '2'],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertFalse((bool) VerificatorDecision::first()->sesuai_rekomendasi_ai);
    }

    #[Test]
    public function keputusan_lengkap_menerima_pengajuan_dan_menetapkan_predikat(): void
    {
        PredicateThreshold::create([
            'tahun' => 2026,
            'nama_predikat' => 'Sangat Inovatif',
            'skor_min' => 0,
            'skor_max' => 99,
        ]);

        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 21, 'bintang_final' => 3],
                    ['indicator_kode' => 22, 'bintang_final' => 2],
                ],
            ])
            ->assertSessionHas('success');

        $submission->refresh();

        $this->assertSame(Submission::STATUS_DITERIMA, $submission->status);
        $this->assertSame('13.00', (string) $submission->total_skor);
        $this->assertSame('Sangat Inovatif', $submission->predikat);
        $this->assertNotNull($submission->decided_at);
        $this->assertSame(2, $submission->decisions()->count());
    }

    #[Test]
    public function baris_tanpa_nilai_diabaikan_bukan_error_validasi(): void
    {
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    0 => ['indicator_kode' => 21, 'bintang_final' => 2],
                    1 => ['indicator_kode' => 22, 'catatan' => 'Belum dinilai.'],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(1, $submission->fresh()->decisions()->count());
    }

    #[Test]
    public function tanpa_nilai_sama_sekali_mengembalikan_error(): void
    {
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 21, 'catatan' => 'Kosong.'],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, $submission->fresh()->decisions()->count());
    }

    #[Test]
    public function indikator_di_luar_pengajuan_ditolak(): void
    {
        $submission = $this->pengajuan();

        Indicator::firstOrCreate(['kode' => 99], [
            'nama' => 'Bukan Scope',
            'bobot' => 1,
            'wajib' => false,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 9,
        ]);

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 99, 'bintang_final' => 3],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, $submission->fresh()->decisions()->count());
    }

    #[Test]
    public function minta_revisi_mengubah_status_dan_menyimpan_catatan(): void
    {
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.minta-revisi', ['submission' => $submission->id]), [
                'catatan' => 'Mohon unggah ulang SK tim dengan kualitas lebih jelas.',
            ])
            ->assertRedirect(route('verifikator.dashboard'))
            ->assertSessionHas('success');

        $submission->refresh();

        $this->assertSame(Submission::STATUS_DIREVISI, $submission->status);
        $this->assertStringContainsString('unggah ulang SK', $submission->catatan_revisi);
        $this->assertDatabaseHas('submission_status_histories', [
            'submission_id' => $submission->id,
            'status_baru' => Submission::STATUS_DIREVISI,
        ]);
    }

    #[Test]
    public function catatan_revisi_terlalu_pendek_ditolak(): void
    {
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.minta-revisi', ['submission' => $submission->id]), [
                'catatan' => 'ok',
            ])
            ->assertSessionHasErrors('catatan');

        $this->assertSame(Submission::STATUS_DIPROSES, $submission->fresh()->status);
    }

    #[Test]
    public function unduh_bukti_diizinkan_untuk_verifikator(): void
    {
        $submission = $this->pengajuan();
        $evidence = Evidence::firstWhere('submission_id', $submission->id);

        $response = $this->actingAs($this->verifikator())
            ->get(route('verifikator.evidence.file', ['evidence' => $evidence->id]));

        // Berkas fisik tidak ada di disk uji -> 404 dari EvidenceStorage,
        // bukan 403: artinya otorisasi lolos.
        $this->assertSame(404, $response->getStatusCode());
    }

    #[Test]
    public function unduh_bukti_ditolak_untuk_inovator_lain(): void
    {
        $submission = $this->pengajuan();
        $evidence = Evidence::firstWhere('submission_id', $submission->id);
        $lain = User::factory()->create(['role' => User::ROLE_INOVATOR, 'aktif' => true]);

        $this->actingAs($lain)
            ->get(route('verifikator.evidence.file', ['evidence' => $evidence->id]))
            ->assertForbidden();
    }

    #[Test]
    public function status_ai_mengembalikan_json_untuk_polling(): void
    {
        $submission = $this->pengajuan();

        $this->actingAs($this->verifikator())
            ->getJson(route('verifikator.review.ai-status', ['submission' => $submission->id]))
            ->assertOk()
            ->assertJson([
                'status' => Submission::STATUS_DIPROSES,
                'assessments' => 1,
                'expected' => 3,
                'berjalan' => false,
            ]);
    }

    #[Test]
    public function retry_job_mengirim_ulang_failed_job(): void
    {
        $this->actingAs($this->verifikator());

        \DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => JalankanAnalisisAi::class]),
            'exception' => "RuntimeException: uji gagal\n#0 {main}",
            'failed_at' => now(),
        ]);

        $job = \DB::table('failed_jobs')->first();

        $this->post(route('verifikator.retry-job', ['id' => $job->id]))
            ->assertSessionHas('success');

        $this->assertSame(0, \DB::table('failed_jobs')->count());
    }

    #[Test]
    public function halaman_gagal_diproses_menampilkan_tombol_retry(): void
    {
        \DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => JalankanAnalisisAi::class]),
            'exception' => "RuntimeException: uji gagal\n#0 {main}",
            'failed_at' => now(),
        ]);

        $this->actingAs($this->verifikator())
            ->get(route('verifikator.gagal-diproses'))
            ->assertOk()
            ->assertSee('Coba Lagi');
    }

    #[Test]
    public function antrian_review_menampilkan_berkas_gagal_ocr(): void
    {
        $submission = $this->pengajuan();
        $submission->evidences()->first()->update([
            'status_ocr' => 'gagal',
            'teks_ocr' => null,
            'catatan' => 'PDF rusak, teks tidak terbaca.',
        ]);

        $this->actingAs($this->verifikator())
            ->get(route('verifikator.antrian-review'))
            ->assertOk()
            ->assertSee('bukti.pdf')
            ->assertSee('Inovasi Uji Review')
            ->assertSee('Gagal OCR');
    }

    #[Test]
    public function retry_antrian_ocr_mendispatch_pipeline_ulang(): void
    {
        Queue::fake();
        $submission = $this->pengajuan();
        $evidence = $submission->evidences()->first();
        $evidence->update(['status_ocr' => 'gagal', 'teks_ocr' => null]);

        $this->actingAs($this->verifikator())
            ->postJson(route('verifikator.antrian-review.retry'), [
                'ids' => [['id' => $evidence->id, 'jenis' => 'ocr']],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        Queue::assertPushed(JalankanAnalisisAi::class);
    }

    #[Test]
    public function retry_antrian_job_mengirim_ulang_failed_job(): void
    {
        $this->actingAs($this->verifikator());

        \DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => JalankanAnalisisAi::class]),
            'exception' => 'RuntimeException: worker mati',
            'failed_at' => now(),
        ]);

        $job = \DB::table('failed_jobs')->first();

        $this->postJson(route('verifikator.antrian-review.retry'), [
            'ids' => [['id' => $job->id, 'jenis' => 'job']],
        ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(0, \DB::table('failed_jobs')->count());
    }

    #[Test]
    public function retry_antrian_dengan_jenis_tidak_kendal_gagal(): void
    {
        $this->actingAs($this->verifikator())
            ->postJson(route('verifikator.antrian-review.retry'), [
                'ids' => [['id' => 1, 'jenis' => 'x'], ['id' => 999, 'jenis' => 'ocr']],
            ])
            ->assertOk()
            ->assertJson(['ok' => false]);
    }

    #[Test]
    public function keputusan_final_bisa_dikoreksi_setelah_diterima(): void
    {
        PredicateThreshold::create([
            'tahun' => 2026,
            'nama_predikat' => 'Sangat Inovatif',
            'skor_min' => 0,
            'skor_max' => 99,
        ]);

        $submission = $this->pengajuan();

        // Siklus 1: nilai lengkap -> diterima (total 13, usulan AI indikator 21 = 3).
        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 21, 'bintang_final' => 3],
                    ['indicator_kode' => 22, 'bintang_final' => 2],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertSame(Submission::STATUS_DITERIMA, $submission->fresh()->status);

        // Siklus 2: koreksi indikator 21 dari 3 -> 2 bintang (status sudah diterima).
        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 21, 'bintang_final' => 2, 'catatan' => 'Bukti kurang, koreksi.'],
                ],
            ])
            ->assertSessionHas('success');

        $submission->refresh();

        // Status tetap diterima, total turun (3*3 + 2*2 = 13 -> 2*3 + 2*2 = 10).
        $this->assertSame(Submission::STATUS_DITERIMA, $submission->status);
        $this->assertSame('10.00', (string) $submission->total_skor);
        $this->assertSame(2, (int) $submission->decisions()->where('indicator_id', $this->indicatorKode(21)->id)->first()->bintang_final);

        // Riwayat mencatat koreksi, bukan "lengkap".
        $koreksi = SubmissionStatusHistory::where('submission_id', $submission->id)
            ->where('catatan', 'like', 'Koreksi%')
            ->first();
        $this->assertNotNull($koreksi);
        $this->assertSame(Submission::STATUS_DITERIMA, $koreksi->status_lama);
        $this->assertSame(Submission::STATUS_DITERIMA, $koreksi->status_baru);

        // Halaman review di status diterima tetap dapat dirender dan keputusan
        // masih dapat diedit (radio aktif + tombol simpan tampil).
        $this->actingAs($this->verifikator())
            ->get(route('verifikator.review', ['submission' => $submission->id]))
            ->assertOk()
            ->assertSee('Simpan Keputusan');
    }

    #[Test]
    public function keputusan_ditolak_untuk_status_ditolak(): void
    {
        $submission = $this->pengajuan();
        $submission->update(['status' => Submission::STATUS_DITOLAK]);

        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 21, 'bintang_final' => 3],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, $submission->fresh()->decisions()->count());
    }

    #[Test]
    public function halaman_review_menampilkan_semua_indikator_dalam_scope(): void
    {
        $submission = $this->pengajuan(); // klaim kode 21 + 22

        // Indikator dalam scope yang TIDAK diklaim pengajuan ini.
        $tidakDiklaim = Indicator::firstOrCreate(['kode' => 23], [
            'nama' => 'Dukungan Anggaran',
            'bobot' => 2,
            'wajib' => false,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 3,
        ]);

        $this->actingAs($this->verifikator())
            ->get(route('verifikator.review', ['submission' => $submission->id]))
            ->assertOk()
            ->assertSee('Kematangan')              // klaim 21
            ->assertSee('Dampak')                  // klaim 22
            ->assertSee($tidakDiklaim->nama)       // 23, belum diklaim
            ->assertSee('Belum diklaim')
            ->assertSee('Tidak dinilai');
    }

    #[Test]
    public function indikator_belum_diklaim_tidak_masuk_keputusan(): void
    {
        $submission = $this->pengajuan();

        Indicator::firstOrCreate(['kode' => 23], [
            'nama' => 'Dukungan Anggaran',
            'bobot' => 2,
            'wajib' => false,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 3,
        ]);

        // Backend tetap menolak keputusan untuk indikator yang tak diklaim,
        // walau kini tampil di halaman review.
        $this->actingAs($this->verifikator())
            ->post(route('verifikator.keputusan.store', ['submission' => $submission->id]), [
                'keputusan' => [
                    ['indicator_kode' => 23, 'bintang_final' => 3],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, $submission->fresh()->decisions()->count());
    }

    #[Test]
    public function inovator_tidak_boleh_akses_halaman_review(): void
    {
        $submission = $this->pengajuan();
        $inovator = User::factory()->create(['role' => User::ROLE_INOVATOR, 'aktif' => true]);

        $this->actingAs($inovator)
            ->get(route('verifikator.review', ['submission' => $submission->id]))
            ->assertForbidden();
    }
}
