<?php

namespace App\Services;

use App\Jobs\JalankanAnalisisAi;
use App\Models\Evidence;
use App\Models\Submission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Inspeksi antrian analisis AI (jobs, failed_jobs, progres cache) dan dispatch idempoten.
 *
 * Menggunakan cache index `analisis_ai:active_ids` agar polling dashboard/antrian
 * berjalan O(1) tanpa melakukan loop Cache::has() ke seluruh baris submissions.
 */
class QueueInspectionService
{
    public const CACHE_RUNNING_PREFIX = 'analisis_ai:';

    public const CACHE_PROGRESS_PREFIX = 'analisis_ai_progress:';

    public const CACHE_ACTIVE_INDEX = 'analisis_ai:active_ids';

    /**
     * Ekstrak submissionId dari JSON payload job Laravel tanpa unserialize() objek.
     */
    public static function ekstrakSubmissionId(?string $rawPayload): int
    {
        if (! $rawPayload) {
            return 0;
        }

        $payload = json_decode($rawPayload, true);
        if (! is_array($payload)) {
            return 0;
        }

        if (isset($payload['data']['submissionId']) && is_numeric($payload['data']['submissionId'])) {
            return (int) $payload['data']['submissionId'];
        }

        $command = $payload['data']['command'] ?? null;
        if (! is_string($command) || $command === '') {
            return 0;
        }

        if (preg_match('/submissionId";i:(\d+);/', $command, $m) === 1) {
            return (int) $m[1];
        }

        return 0;
    }

    /**
     * Daftarkan submissionId ke index aktif (TTL 20 menit) dengan atomic cache lock.
     */
    public static function tandaiAktif(int $submissionId): void
    {
        if ($submissionId <= 0) {
            return;
        }

        self::ubahIndexDenganLock(function (array $index, int $now) use ($submissionId): array {
            $index[$submissionId] = $now + 1200;

            return $index;
        });
    }

    /**
     * Bersihkan seluruh flag/progres cache saat job analisis selesai atau gagal permanen.
     */
    public static function tandaiSelesai(int $submissionId): void
    {
        Cache::forget(self::CACHE_RUNNING_PREFIX.$submissionId);
        Cache::forget(self::CACHE_PROGRESS_PREFIX.$submissionId);

        self::ubahIndexDenganLock(function (array $index) use ($submissionId): array {
            unset($index[$submissionId]);

            return $index;
        });
    }

    /**
     * @param  callable(array<int, int>, int): array<int, int>  $mutator
     */
    private static function ubahIndexDenganLock(callable $mutator): void
    {
        $jalankan = function () use ($mutator): void {
            $now = now()->timestamp;
            $index = self::bacaIndexAktif($now);
            $baru = $mutator($index, $now);
            Cache::put(self::CACHE_ACTIVE_INDEX, $baru, now()->addMinutes(25));
        };

        try {
            Cache::lock('lock:'.self::CACHE_ACTIVE_INDEX, 5)->block(2, $jalankan);
        } catch (\Throwable) {
            $jalankan();
        }
    }

    /**
     * Cari baris failed_jobs secara aman di PostgreSQL (hindari cast UUID ke bigint).
     */
    public function cariFailedJob(string $id): ?object
    {
        $query = DB::table('failed_jobs');

        if (ctype_digit($id)) {
            return $query->where('id', (int) $id)->first();
        }

        return $query->where('uuid', $id)->first();
    }

    /**
     * Dispatch JalankanAnalisisAi dengan deduplikasi cache agar klik ganda tidak memicu
     * dua eksekusi LLM paralel. Mengembalikan true jika job baru benar-benar dimasukkan.
     */
    public function dispatchAnalisisAi(int $submissionId): bool
    {
        $runningKey = self::CACHE_RUNNING_PREFIX.$submissionId;

        if (! Cache::add($runningKey, true, now()->addMinutes(15))) {
            return false;
        }

        self::tandaiAktif($submissionId);

        Cache::put(self::CACHE_PROGRESS_PREFIX.$submissionId, [
            'tahap' => 'Menunggu antrian worker',
            'detail' => 'Job analisis AI berada di antrian worker...',
            'persen' => 5,
        ], now()->addMinutes(15));

        JalankanAnalisisAi::dispatch($submissionId);

        return true;
    }

    /**
     * Kirim ulang failed job dan hidupkan kembali indikator progres jika submissionId terdeteksi.
     */
    public function retryFailedJob(object $baris): void
    {
        $submissionId = self::ekstrakSubmissionId($baris->payload ?? null);

        if ($submissionId > 0) {
            Cache::put(self::CACHE_RUNNING_PREFIX.$submissionId, true, now()->addMinutes(15));
            self::tandaiAktif($submissionId);
            Cache::put(self::CACHE_PROGRESS_PREFIX.$submissionId, [
                'tahap' => 'Dikirim ulang ke antrian',
                'detail' => 'Menunggu worker memproses ulang analisis AI...',
                'persen' => 5,
            ], now()->addMinutes(15));
        }

        Artisan::call('queue:retry', ['id' => [$baris->uuid]]);
    }

    /**
     * Ambil daftar pengajuan yang sedang dianalisis atau menunggu di tabel `jobs`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeAiProgress(): array
    {
        $index = self::bacaIndexAktif(now()->timestamp);
        $kandidatIds = collect(array_keys($index))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0 && Cache::has(self::CACHE_RUNNING_PREFIX.$id))
            ->values();

        // Fallback terbatasi (maks 30 terbaru) hanya jika index kosong, misalnya saat flag
        // disuntik langsung ke cache di luar dispatchAnalisisAi (worker lama/pengujian).
        if ($kandidatIds->isEmpty()) {
            $kandidatIds = Submission::query()
                ->whereIn('status', DecisionService::statusBolehDiputuskan())
                ->orderByDesc('id')
                ->limit(30)
                ->pluck('id')
                ->filter(fn (int $id) => Cache::has(self::CACHE_RUNNING_PREFIX.$id))
                ->values();
        }

        if (Schema::hasTable('jobs')) {
            $queuedIds = DB::table('jobs')
                ->orderBy('id')
                ->limit(100)
                ->pluck('payload')
                ->map(fn ($raw) => self::ekstrakSubmissionId(is_string($raw) ? $raw : null))
                ->filter(fn (int $id) => $id > 0);

            $kandidatIds = $kandidatIds->merge($queuedIds)->unique()->values();
        }

        if ($kandidatIds->isEmpty()) {
            return [];
        }

        return Submission::query()
            ->select(['id', 'judul', 'opd', 'tahun'])
            ->whereIn('id', $kandidatIds)
            ->orderByDesc('id')
            ->get()
            ->map(function (Submission $sub) {
                $progres = (array) Cache::get(self::CACHE_PROGRESS_PREFIX.$sub->id, []);

                return [
                    'id' => $sub->id,
                    'kode' => $sub->kode,
                    'judul' => $sub->judul,
                    'opd' => $sub->opd,
                    'tahap' => (string) ($progres['tahap'] ?? 'Menunggu antrian worker'),
                    'detail' => (string) ($progres['detail'] ?? 'Job analisis AI berada di antrian worker...'),
                    'persen' => (int) ($progres['persen'] ?? 5),
                    'reviewUrl' => route('verifikator.review', ['submission' => $sub]),
                ];
            })
            ->all();
    }

    /**
     * Ambil failed_jobs beserta submission terkait dalam 2 query (tanpa N+1).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function daftarFailedJobs(): Collection
    {
        $rows = DB::table('failed_jobs')->orderByDesc('failed_at')->limit(50)->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $subIds = $rows
            ->map(fn ($j) => self::ekstrakSubmissionId($j->payload ?? null))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $submissions = $subIds->isNotEmpty()
            ? Submission::withCount('evidences')
                ->with(['parameters.indicator'])
                ->whereIn('id', $subIds)
                ->get()
                ->keyBy('id')
            : collect();

        return $rows->map(function ($job) use ($submissions) {
            $payload = (array) (json_decode((string) ($job->payload ?? ''), true) ?: []);
            $submissionId = self::ekstrakSubmissionId($job->payload ?? null);
            $sub = $submissionId > 0 ? $submissions->get($submissionId) : null;
            $attempts = max(1, (int) ($payload['attempts'] ?? 1));
            $exception = (string) ($job->exception ?? '');

            return [
                'id' => $job->id,
                'uuid' => $job->uuid,
                'display_name' => class_basename((string) ($payload['displayName'] ?? 'JalankanAnalisisAi')),
                'submission' => $sub,
                'submission_id' => $submissionId,
                'attempts' => $attempts,
                'jenis_error' => $this->jenisError($exception),
                'ringkasan_error' => $this->ringkasanErrorAman($exception),
                'ikon' => $this->ikonGagalJob($exception),
                'label' => $this->labelGagalJob($exception),
                'failed_at' => $job->failed_at ? Carbon::parse($job->failed_at) : null,
            ];
        });
    }

    /**
     * Total item gagal (failed_jobs + evidence status_ocr = gagal).
     */
    public function totalGagal(): int
    {
        return DB::table('failed_jobs')->count()
            + Evidence::where('status_ocr', 'gagal')->count();
    }

    public function jenisError(string $exception): string
    {
        $barisPertama = trim(strtok($exception, "\n") ?: '');
        $pos = strpos($barisPertama, ':');
        $kelas = $pos !== false ? trim(substr($barisPertama, 0, $pos)) : $barisPertama;

        return $kelas !== '' ? class_basename($kelas) : 'Exception';
    }

    /**
     * Pesan error singkat tanpa membocorkan path internal/SQL/stack trace ke UI.
     */
    public function ringkasanErrorAman(string $exception): string
    {
        if (stripos($exception, 'timeout') !== false || stripos($exception, 'timed out') !== false) {
            return 'Proses analisis melebihi batas waktu (timeout). Silakan coba ulang.';
        }

        if (stripos($exception, 'SQLSTATE') !== false) {
            return 'Terjadi kendala saat menyimpan hasil ke basis data. Periksa log server.';
        }

        $barisPertama = trim(strtok($exception, "\n") ?: '');
        $pos = strpos($barisPertama, ':');
        $pesan = $pos !== false ? trim(substr($barisPertama, $pos + 1)) : $barisPertama;
        $pesan = preg_replace('/\b[A-Za-z]:\\\\[^\s]+|\/(?:var|home|srv|app|usr|tmp)\/[^\s]+/', '[path]', $pesan) ?? $pesan;

        return $pesan !== '' ? Str::limit($pesan, 160) : 'Job gagal dijalankan. Periksa log worker.';
    }

    /**
     * @return array<int, int> map [submissionId => expiresAtTimestamp]
     */
    private static function bacaIndexAktif(int $now): array
    {
        $raw = Cache::get(self::CACHE_ACTIVE_INDEX, []);
        if (! is_array($raw)) {
            return [];
        }

        $aktif = [];
        foreach ($raw as $id => $expiresAt) {
            if (is_numeric($id) && is_numeric($expiresAt) && (int) $expiresAt > $now) {
                $aktif[(int) $id] = (int) $expiresAt;
            }
        }

        return $aktif;
    }

    private function ikonGagalJob(string $exception): string
    {
        return (stripos($exception, 'timeout') !== false || stripos($exception, 'timed out') !== false)
            ? 'timeout'
            : 'other';
    }

    private function labelGagalJob(string $exception): string
    {
        return (stripos($exception, 'timeout') !== false || stripos($exception, 'timed out') !== false)
            ? 'Timeout'
            : 'Gagal Antrian';
    }
}
