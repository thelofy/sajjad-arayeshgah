<?php
declare(strict_types=1);

/** Fixed-window rate limiter stored in MySQL (works on any shared host). */
final class RateLimiter
{
    /** Returns true if the action is allowed, false if the limit is reached. */
    public static function hit(string $key, int $max, int $windowSec): bool
    {
        $key = substr(hash('sha256', $key), 0, 64);
        $now = time();
        $row = DB::one('SELECT hits, reset_at FROM rate_limits WHERE `key`=?', [$key]);
        if (!$row || (int)$row['reset_at'] <= $now) {
            DB::run('REPLACE INTO rate_limits (`key`,hits,reset_at) VALUES (?,1,?)', [$key, $now + $windowSec]);
            return true;
        }
        if ((int)$row['hits'] >= $max) return false;
        DB::run('UPDATE rate_limits SET hits=hits+1 WHERE `key`=?', [$key]);
        return true;
    }

    public static function tooMany(string $key, int $max): bool
    {
        $key = substr(hash('sha256', $key), 0, 64);
        $row = DB::one('SELECT hits, reset_at FROM rate_limits WHERE `key`=?', [$key]);
        return $row && (int)$row['reset_at'] > time() && (int)$row['hits'] >= $max;
    }

    public static function clear(string $key): void
    {
        DB::run('DELETE FROM rate_limits WHERE `key`=?', [substr(hash('sha256', $key), 0, 64)]);
    }

    public static function cleanup(): void
    {
        DB::run('DELETE FROM rate_limits WHERE reset_at < ?', [time()]);
    }
}
