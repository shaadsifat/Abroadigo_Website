<?php

declare(strict_types=1);

namespace App\Core;

/** Secure session handling (PLAN 17): HttpOnly, SameSite=Lax, Secure on HTTPS. */
final class Session
{
    public static function start(bool $secure): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name((string) config('session.name', 'abroadigo_sess'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) (60 * (int) config('session.idle_minutes', 120)));
        session_start();

        // Flash data lives for exactly one more request.
        $_SESSION['_flash_old'] = $_SESSION['_flash_new'] ?? [];
        $_SESSION['_flash_new'] = [];
        if (isset($_SESSION['_old_keep'])) {
            unset($_SESSION['_old_keep']);
        } else {
            unset($_SESSION['_old']);
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        session_destroy();
    }

    /** Flash a message (toast) for the next request: type = success|error|info|warning. */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash_new'][] = ['type' => $type, 'message' => $message];
    }

    public static function flashes(): array
    {
        return $_SESSION['_flash_old'] ?? [];
    }

    /** Keep submitted input for re-filling a form after a validation redirect. */
    public static function keepInput(array $input): void
    {
        unset($input['password'], $input['password_confirm'], $input['_csrf']);
        $_SESSION['_old'] = $input;
        $_SESSION['_old_keep'] = true;
    }
}
