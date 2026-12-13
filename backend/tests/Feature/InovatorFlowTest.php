<?php

namespace Tests\Feature;

use App\Models\Indicator;
use App\Models\IndicatorTier;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InovatorFlowTest extends TestCase
{
    use RefreshDatabase;

    private function inovator(): User
    {
        return User::factory()->create([
            'email' => 'inovator@uji.test',
            'password' => bcrypt('rahasia123'),
            'role' => User::ROLE_INOVATOR,
            'aktif' => true,
            'instansi' => 'Dinas Kominfo',
        ]);
    }

    private function indikatorDenganTier(int $tahun = 2026): array
    {
        $indikator = Indicator::create([
            'kode' => 21,
            'nama' => 'Regulasi Inovasi Daerah',
            'bobot' => 3,
            'wajib' => true,
            'tipe_bukti' => 'pdf',
            'dalam_scope' => true,
            'urutan' => 1,
        ]);

        $tier = IndicatorTier::create([
            'indicator_id' => $indikator->id,
            'tahun' => $tahun,
            'bintang' => 3,
            'label' => 'Peraturan Daerah',
            'deskripsi_bukti' => 'Salinan Perda.',
        ]);

        return [$indikator, $tier];
    }

    private function draft(User $user, int $tahun = 2026): Submission
    {
        return Submission::create([
            'user_id' => $user->id,
            'judul' => 'Inovasi Uji',
            'opd' => 'Dinas Kominfo',
            'tahun' => $tahun,
            'status' => Submission::STATUS_DRAFT,
        ]);
    }

    #[Test]
    public function inovator_masuk_ke_halaman_pengajuan(): void
    {
        $this->inovator();

        $this->post('/login', [
            'email' => 'inovator@uji.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('inovator.index'));
    }

    #[Test]
    public function inovator_tidak_boleh_membuka_halaman_admin(): void
    {
        $this->actingAs($this->inovator())
            ->get('/admin/dashboard')
            ->assertStatus(403);
    }

    #[Test]
    public function buat_draft_menyimpan_submission(): void
    {
        $inovator = $this->inovator();

        $this->actingAs($inovator)->post('/inovator', [
            'judul' => 'Dashboard Banjir',
            'opd' => 'Dinas Kominfo',
            'tahun' => 2026,
        ])->assertRedirect();

        $this->assertDatabaseHas('submissions', [
            'user_id' => $inovator->id,
            'judul' => 'Dashboard Banjir',
            'status' => Submission::STATUS_DRAFT,
        ]);
    }

    #[Test]
    public function inovator_lain_tidak_bisa_melihat_pengajuan_orang(): void
    {
        $pemilik = $this->inovator();
        $submission = $this->draft($pemilik);

        $lain = User::factory()->create(['role' => User::ROLE_INOVATOR, 'aktif' => true]);

        $this->actingAs($lain)->get("/inovator/{$submission->id}")->assertStatus(404);
    }

    #[Test]
    public function simpan_parameter_menyimpan_tier_dan_bintang(): void
    {
        $inovator = $this->inovator();
        $submission = $this->draft($inovator);
        [$indikator, $tier] = $this->indikatorDenganTier();

        $this->actingAs($inovator)->post("/inovator/{$submission->id}/parameter", [
            'indicator_id' => $indikator->id,
            'tier_id' => $tier->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('submission_parameters', [
            'submission_id' => $submission->id,
            'indicator_id' => $indikator->id,
            'tier_id' => $tier->id,
            'bintang_diklaim' => 3,
        ]);
    }

    #[Test]
    public function tier_tahun_lain_ditolak(): void
    {
        $inovator = $this->inovator();
        $submission = $this->draft($inovator, tahun: 2026);
        [$indikator, $tier] = $this->indikatorDenganTier(2025);

        $this->actingAs($inovator)->post("/inovator/{$submission->id}/parameter", [
            'indicator_id' => $indikator->id,
            'tier_id' => $tier->id,
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('submission_parameters', 0);
    }

    #[Test]
    public function unggah_bukti_menyimpan_berkas_dan_baris(): void
    {
        Storage::fake('local');
        config(['filesystems.evidence_disk' => 'local']);

        $inovator = $this->inovator();
        $submission = $this->draft($inovator);
        [$indikator] = $this->indikatorDenganTier();

        $this->actingAs($inovator)->post("/inovator/{$submission->id}/evidence", [
            'indicator_id' => $indikator->id,
            'file' => UploadedFile::fake()->create('bukti.pdf', 512, 'application/pdf'),
            'tahun_dokumen' => 2026,
        ])->assertRedirect();

        $this->assertDatabaseHas('evidences', [
            'submission_id' => $submission->id,
            'indicator_id' => $indikator->id,
            'nama_asli' => 'bukti.pdf',
            'tipe_file' => 'pdf',
            'status_ocr' => 'belum',
        ]);
    }

    #[Test]
    public function submit_tanpa_parameter_ditolak(): void
    {
        $inovator = $this->inovator();
        $submission = $this->draft($inovator);

        $this->actingAs($inovator)->post("/inovator/{$submission->id}/submit")
            ->assertSessionHas('error');

        $this->assertSame(Submission::STATUS_DRAFT, $submission->fresh()->status);
    }

    #[Test]
    public function submit_mengubah_status_dan_menulis_riwayat(): void
    {
        $inovator = $this->inovator();
        $submission = $this->draft($inovator);
        [$indikator, $tier] = $this->indikatorDenganTier();

        $param = $submission->parameters()->create([
            'indicator_id' => $indikator->id,
            'tier_id' => $tier->id,
            'bintang_diklaim' => 3,
        ]);

        $submission->evidences()->create([
            'indicator_id' => $indikator->id,
            'submission_parameter_id' => $param->id,
            'nama_asli' => 'regulasi.pdf',
            'path' => 'evidences/'.$submission->id.'/regulasi.pdf',
            'tipe_file' => 'pdf',
            'ukuran' => 1024,
            'status_ocr' => 'belum',
        ]);

        $this->actingAs($inovator)->post("/inovator/{$submission->id}/submit")
            ->assertRedirect(route('inovator.submit.sukses', $submission));

        $submission->refresh();

        $this->assertSame(Submission::STATUS_DIAJUKAN, $submission->status);
        $this->assertNotNull($submission->submitted_at);
        $this->assertDatabaseHas('submission_status_histories', [
            'submission_id' => $submission->id,
            'status_baru' => Submission::STATUS_DIAJUKAN,
            'oleh_user_id' => $inovator->id,
        ]);
    }

    #[Test]
    public function pengajuan_terkirim_tidak_bisa_diubah_lagi(): void
    {
        $inovator = $this->inovator();
        $submission = $this->draft($inovator);
        $submission->update(['status' => Submission::STATUS_DIAJUKAN]);
        [$indikator, $tier] = $this->indikatorDenganTier();

        $this->actingAs($inovator)->post("/inovator/{$submission->id}/parameter", [
            'indicator_id' => $indikator->id,
            'tier_id' => $tier->id,
        ])->assertStatus(403);
    }
}
