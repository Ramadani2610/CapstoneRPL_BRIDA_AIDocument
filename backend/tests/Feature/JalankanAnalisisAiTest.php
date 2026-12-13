<?php

namespace Tests\Feature;

use App\Jobs\JalankanAnalisisAi;
use App\Models\AiAssessment;
use App\Models\Indicator;
use App\Models\Submission;
use App\Models\User;
use App\Services\LlmClient;
use App\Services\OcrService;
use App\Services\PhysicalGateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class JalankanAnalisisAiTest extends TestCase
{
    use RefreshDatabase;

    private function submission(): Submission
    {
        $user = User::factory()->create(['role' => User::ROLE_INOVATOR]);
        $submission = Submission::create([
            'user_id' => $user->id,
            'judul' => 'Inovasi Uji',
            'opd' => 'Dinas Uji',
            'tahun' => 2026,
            'status' => Submission::STATUS_DIPROSES,
        ]);

        $indikator = Indicator::firstOrCreate(
            ['kode' => 21],
            [
                'nama' => 'Kematangan',
                'bobot' => 3,
                'wajib' => true,
                'tipe_bukti' => 'pdf',
                'dalam_scope' => true,
                'urutan' => 1,
            ],
        );

        $submission->parameters()->create([
            'indicator_id' => $indikator->id,
            'bintang_diklaim' => 3,
        ]);

        $submission->evidences()->create([
            'indicator_id' => $indikator->id,
            'nama_asli' => 'bukti.pdf',
            'path' => 'evidences/1/bukti.pdf',
            'tipe_file' => 'pdf',
            'ukuran' => 1024,
            'teks_ocr' => 'Dokumen inovasi lengkap dengan data kematangan.',
            'status_ocr' => 'berhasil',
        ]);

        return $submission->fresh();
    }

    #[Test]
    public function tanpa_llm_aktif_tetap_menulis_placeholder(): void
    {
        config(['services.llm.enabled' => false]);

        $submission = $this->submission();

        (new JalankanAnalisisAi($submission->id))->handle(
            app(PhysicalGateService::class),
            app(OcrService::class),
            app(LlmClient::class),
        );

        $this->assertDatabaseHas('ai_assessments', [
            'submission_id' => $submission->id,
            'mesin' => 'placeholder',
            'usulan_bintang' => null,
        ]);
    }

    #[Test]
    public function llm_aktif_menulis_usulan_bintang(): void
    {
        config([
            'services.llm.enabled' => true,
            'services.llm.base_url' => 'http://llm.test/v1',
            'services.llm.model' => 'uji',
        ]);

        Http::fake([
            'llm.test/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'usulan_bintang' => 3,
                            'keyakinan' => 0.9,
                            'ringkasan' => 'Bukti kuat.',
                            'fakta' => ['data kematangan lengkap'],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $submission = $this->submission();

        (new JalankanAnalisisAi($submission->id))->handle(
            app(PhysicalGateService::class),
            app(OcrService::class),
            app(LlmClient::class),
        );

        $llm = AiAssessment::where('submission_id', $submission->id)->where('mesin', 'llm')->first();

        $this->assertNotNull($llm);
        $this->assertSame(3, $llm->usulan_bintang);
        $this->assertSame('Bukti kuat.', $llm->ringkasan);
    }

    #[Test]
    public function llm_error_tidak_membatalkan_indikator_lain(): void
    {
        config([
            'services.llm.enabled' => true,
            'services.llm.base_url' => 'http://llm.test/v1',
            'services.llm.model' => 'uji',
        ]);

        Http::fake(['llm.test/*' => Http::response('boom', 500)]);

        $submission = $this->submission();

        (new JalankanAnalisisAi($submission->id))->handle(
            app(PhysicalGateService::class),
            app(OcrService::class),
            app(LlmClient::class),
        );

        $this->assertDatabaseHas('ai_assessments', [
            'submission_id' => $submission->id,
            'mesin' => 'rules',
        ]);

        $llm = AiAssessment::where('submission_id', $submission->id)->where('mesin', 'llm')->first();

        $this->assertNotNull($llm);
        $this->assertNull($llm->usulan_bintang);
        $this->assertStringContainsString('LLM error', $llm->ringkasan);
    }
}
