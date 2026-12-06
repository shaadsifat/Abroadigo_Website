<?php

declare(strict_types=1);

namespace App\Core;

/** Fixed-window rate limiter on the `rate_limits` table. */
final class RateLimiter
{
    /** Returns true if the action is allowed (and counts it). */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $key = substr($key, 0, 120);
        $row = DB::one('SELECT hits, window_start FROM rate_limits WHERE k = ?', [$key]);
        $now = time();
        if ($row === null || strtotime($row['window_start']) + $windowSeconds <= $now) {
            DB::query(
                'INSERT INTO rate_limits (k, hits, window_start) VALUES (?, 1, NOW())
                 ON DUPLICATE KEY UPDATE hits = 1, window_start = NOW()',
                [$key]
            );
            return true;
        }
        if ((int) $row['hits'] >= $max) {
            return false;
        }
        DB::query('UPDATE rate_limits SET hits = hits + 1 WHERE k = ?', [$key]);
        return true;
    }
}
