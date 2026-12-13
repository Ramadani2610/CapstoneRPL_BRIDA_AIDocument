<?php

namespace Tests\Feature;

use App\Support\DatabaseProfile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DatabaseProfileTest extends TestCase
{
    protected function tearDown(): void
    {
        DatabaseProfile::forgetProbe();

        parent::tearDown();
    }

    #[Test]
    public function cloud_profile_never_probes_the_local_server(): void
    {
        config(['database.profile' => DatabaseProfile::CLOUD]);
        DatabaseProfile::forgetProbe();

        $this->assertSame(DatabaseProfile::CLOUD_CONNECTION, DatabaseProfile::connection());
        $this->assertSame('cloud', DatabaseProfile::resolved());
        $this->assertFalse(DatabaseProfile::localReachable());
    }

    #[Test]
    public function local_profile_pins_the_local_connection(): void
    {
        config(['database.profile' => DatabaseProfile::LOCAL]);

        $this->assertSame(DatabaseProfile::LOCAL_CONNECTION, DatabaseProfile::connection());
        $this->assertSame('local', DatabaseProfile::resolved());
    }

    #[Test]
    public function auto_falls_back_when_the_local_port_is_closed(): void
    {
        config([
            'database.profile' => DatabaseProfile::AUTO,
            // Port 1 is never open, this stands in for a stopped local server.
            'database.connections.pgsql_local.host' => '127.0.0.1',
            'database.connections.pgsql_local.port' => 1,
            'database.fallback_probe_timeout' => 0.1,
        ]);

        DatabaseProfile::forgetProbe();

        $this->assertFalse(DatabaseProfile::localReachable());
        $this->assertSame(DatabaseProfile::CLOUD_CONNECTION, DatabaseProfile::connection());
    }

    #[Test]
    public function auto_uses_local_when_the_probe_succeeds(): void
    {
        config([
            'database.profile' => DatabaseProfile::AUTO,
            'database.connections.pgsql_local.host' => '127.0.0.1',
            'database.connections.pgsql_local.port' => 5432,
            'database.fallback_probe_timeout' => 0.1,
        ]);

        DatabaseProfile::forgetProbe();

        // Environment dependent: only assert the mapping when the port answers.
        $socket = @fsockopen('127.0.0.1', 5432, $errno, $errstr, 0.1);

        if (! is_resource($socket)) {
            $this->assertSame(DatabaseProfile::CLOUD_CONNECTION, DatabaseProfile::connection());

            return;
        }

        fclose($socket);

        $this->assertSame(DatabaseProfile::LOCAL_CONNECTION, DatabaseProfile::connection());
    }

    #[Test]
    public function unknown_profile_values_fall_back_to_auto(): void
    {
        config(['database.profile' => 'nonsense']);

        $this->assertSame(DatabaseProfile::AUTO, DatabaseProfile::requested());
    }
}
