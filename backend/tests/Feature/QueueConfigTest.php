<?php

namespace Tests\Feature;

use App\Jobs\JalankanAnalisisAi;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QueueConfigTest extends TestCase
{
    #[Test]
    public function retry_after_melebihi_timeout_job_analisis(): void
    {
        $retryAfter = (int) config('queue.connections.database.retry_after');
        $timeout = (new JalankanAnalisisAi(1))->timeout;

        $this->assertGreaterThan(
            $timeout,
            $retryAfter,
            "retry_after ({$retryAfter}s) harus lebih besar dari timeout job ({$timeout}s), "
            .'kalau tidak job di-retry saat masih berjalan.',
        );
    }

    #[Test]
    public function antrian_database_tersedia_di_testing(): void
    {
        $this->assertSame('database', config('queue.connections.database.driver'));
        $this->assertSame('jobs', config('queue.connections.database.table'));
    }
}
