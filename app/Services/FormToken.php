<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Stateless signed form timestamp (PLAN 8.1): works on cached public pages (no session needed).
 * Proves the form came from this site and enforces a minimum fill time. JS refreshes it on first focus.
 */
final class FormToken
{
    private const MIN_SECONDS = 3;
    private const MAX_AGE = 7 * 86400;

    public static function make(?int $ts = null): string
    {
        $ts ??= time();
        return $ts . '.' . substr(hash_hmac('sha256', 'form|' . $ts, self::key()), 0, 32);
    }

    /** Returns null when valid, otherwise a reason code (bad|fast|old). */
    public static function check(string $token): ?string
    {
        if (!preg_match('/^(\d{9,11})\.([a-f0-9]{32})$/', $token, $m)) {
            return 'bad';
        }
        if (!hash_equals(substr(hash_hmac('sha256', 'form|' . $m[1], self::key()), 0, 32), $m[2])) {
            return 'bad';
        }
        $age = time() - (int) $m[1];
        if ($age < self::MIN_SECONDS) {
            return 'fast';
        }
        return $age > self::MAX_AGE ? 'old' : null;
    }

    private static function key(): string
    {
        $k = (string) config('app.key', '');
        return $k !== '' ? $k : 'abroadigo-dev-key';
    }
}
