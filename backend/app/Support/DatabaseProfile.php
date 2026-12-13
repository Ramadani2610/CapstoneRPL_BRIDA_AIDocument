<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Resolves which PostgreSQL to use: local first, cloud as the fallback.
 *
 * DB_PROFILE decides what to try:
 *   auto  - prefer local, fall back to cloud when it does not answer (default)
 *   local - local only, fail loudly instead of silently writing to the cloud
 *   cloud - cloud only, never probe the local server
 *
 * The probe is a raw TCP connect cached in storage/framework, so a running
 * local server costs a fraction of a millisecond and a missing one costs at
 * most one short timeout per cache window instead of one per request.
 */
final class DatabaseProfile
{
    public const AUTO = 'auto';

    public const LOCAL = 'local';

    public const CLOUD = 'cloud';

    public const LOCAL_CONNECTION = 'pgsql_local';

    public const CLOUD_CONNECTION = 'pgsql_cloud';

    /** Seconds a "server answered" result stays valid. */
    private const TTL_UP = 10;

    /** Seconds a "server silent" result stays valid. */
    private const TTL_DOWN = 60;

    private static ?bool $memo = null;

    /**
     * Connection name to use for this request.
     */
    public static function connection(): string
    {
        return match (self::requested()) {
            self::LOCAL => self::LOCAL_CONNECTION,
            self::CLOUD => self::CLOUD_CONNECTION,
            default => self::localReachable() ? self::LOCAL_CONNECTION : self::CLOUD_CONNECTION,
        };
    }

    /**
     * Profile requested through the environment, normalised to a known value.
     * Di lingkungan production, mode `auto` tidak pernah mem-probe localhost secara diam-diam
     * melainkan langsung mengarah ke `cloud` kecuali `DB_PROFILE=local` diset eksplisit.
     */
    public static function requested(): string
    {
        $profile = strtolower(trim((string) config('database.profile', self::AUTO)));
        $normal = in_array($profile, [self::AUTO, self::LOCAL, self::CLOUD], true) ? $profile : self::AUTO;

        if ($normal === self::AUTO && config('app.env') === 'production') {
            return self::CLOUD;
        }

        return $normal;
    }

    /**
     * 'local' or 'cloud' for the connection that would be used right now.
     */
    public static function resolved(): string
    {
        return self::connection() === self::LOCAL_CONNECTION ? self::LOCAL : self::CLOUD;
    }

    /**
     * True when the local server accepts a TCP connection.
     */
    public static function localReachable(): bool
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        if (self::requested() === self::CLOUD) {
            return self::$memo = false;
        }

        $cached = self::readCache();

        if ($cached !== null) {
            return self::$memo = $cached;
        }

        $connection = (array) config('database.connections.'.self::LOCAL_CONNECTION, []);
        $host = (string) ($connection['host'] ?? '');
        $port = (int) ($connection['port'] ?? 5432);
        $timeout = max(0.05, (float) config('database.fallback_probe_timeout', 0.2));

        $up = false;

        if ($host !== '') {
            $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);

            if (is_resource($socket)) {
                fclose($socket);
                $up = true;
            } else {
                Log::debug('Local PostgreSQL unreachable, using cloud.', [
                    'host' => $host,
                    'port' => $port,
                    'error' => $errstr ?: $errno,
                ]);
            }
        }

        self::writeCache($up);

        return self::$memo = $up;
    }

    /**
     * Drop the memoised value and the on-disk cache, forcing a fresh probe.
     */
    public static function forgetProbe(): void
    {
        self::$memo = null;
        @unlink(self::cachePath());
    }

    private static function readCache(): ?bool
    {
        $path = self::cachePath();

        if (! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);

        if ($raw === false || $raw === '') {
            return null;
        }

        [$stamp, $up] = array_pad(explode('|', trim($raw), 2), 2, null);

        if (! is_numeric($stamp) || $up === null) {
            return null;
        }

        $ttl = $up === '1' ? self::TTL_UP : self::TTL_DOWN;

        if ((time() - (int) $stamp) > $ttl) {
            return null;
        }

        return $up === '1';
    }

    private static function writeCache(bool $up): void
    {
        $path = self::cachePath();

        @mkdir(dirname($path), 0775, true);
        @file_put_contents($path, time().'|'.($up ? '1' : '0'), LOCK_EX);
    }

    private static function cachePath(): string
    {
        return storage_path('framework/database-profile.cache');
    }
}
