<?php

namespace App\Console\Commands;

use App\Support\DatabaseProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DatabaseProfileStatus extends Command
{
    protected $signature = 'db:profile {--ping : run a real query on the resolved connection}';

    protected $description = 'Show which PostgreSQL profile is active (local or cloud)';

    public function handle(): int
    {
        $requested = DatabaseProfile::requested();
        DatabaseProfile::forgetProbe();
        $resolved = DatabaseProfile::resolved();
        $connection = DatabaseProfile::connection();

        $this->table(['Setting', 'Value'], [
            ['DB_PROFILE', $requested],
            ['Local server', DatabaseProfile::localReachable() ? 'reachable' : 'unreachable'],
            ['Resolved', $resolved],
            ['Connection', $connection],
            ['Host', config("database.connections.{$connection}.host")],
            ['Database', config("database.connections.{$connection}.database")],
        ]);

        if ($requested === DatabaseProfile::AUTO && $resolved === DatabaseProfile::CLOUD) {
            $this->warn('Local PostgreSQL is not answering, so the cloud database is in use.');
        }

        if ($requested === DatabaseProfile::LOCAL && $resolved === DatabaseProfile::LOCAL) {
            $this->line('Pinned to local: requests fail loudly instead of writing to the cloud.');
        }

        if ($this->option('ping')) {
            $start = microtime(true);

            try {
                $rows = DB::connection($connection)->table('migrations')->count();
                $ms = (microtime(true) - $start) * 1000;
                $this->info(sprintf('Query OK in %.0f ms (%d migrations recorded).', $ms, $rows));
            } catch (\Throwable $e) {
                $this->error('Query failed: '.$e->getMessage());

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
