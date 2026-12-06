<?php

declare(strict_types=1);

namespace App\Core;

/** Session-bound CSRF token, checked on every POST (PLAN 17). */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(Request $request): bool
    {
        $sent = (string) ($request->post['_csrf'] ?? $request->server['HTTP_X_CSRF_TOKEN'] ?? '');
        return $sent !== '' && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $sent);
    }
}
