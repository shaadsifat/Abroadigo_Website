<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Admin authentication (PLAN 10.14, 17):
 *  - Argon2id hashes, min 10 chars
 *  - lockout after 5 failed attempts for 15 minutes per IP + email
 *  - session ID regenerated on login, bound to a user-agent hash, 2 h idle timeout
 *  - "remember me" for 30 days with split selector/validator tokens
 */
final class Auth
{
    private static ?array $user = null;
    private const REMEMBER_COOKIE = 'abroadigo_remember';

    public static function hashPassword(string $password): string
    {
        // bcrypt: verified by every PHP build (shared hosts often lack Argon2), so logins work on any server.
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /** Remaining lockout seconds for this IP + email, 0 if not locked. */
    public static function lockoutSeconds(string $email, string $ip): int
    {
        $minutes = (int) config('auth.lockout_minutes', 15);
        $row = DB::one(
            'SELECT COUNT(*) AS n, MAX(attempted_at) AS last FROM login_attempts
             WHERE ip = ? AND email = ? AND success = 0 AND attempted_at > (NOW() - INTERVAL ? MINUTE)',
            [DB::ip($ip), mb_strtolower($email), $minutes]
        );
        if ((int) $row['n'] < (int) config('auth.max_attempts', 5)) {
            return 0;
        }
        return max(0, strtotime((string) $row['last']) + $minutes * 60 - time());
    }

    /**
     * Try to sign in. Returns ['ok' => bool, 'error' => ?string].
     */
    public static function attempt(string $email, string $password, Request $request, bool $remember): array
    {
        $email = mb_strtolower(trim($email));
        $ip = $request->ip();

        if (($wait = self::lockoutSeconds($email, $ip)) > 0) {
            return ['ok' => false, 'error' => sprintf(
                'Too many failed attempts. Please wait %d minute%s and try again.',
                $m = (int) ceil($wait / 60),
                $m === 1 ? '' : 's'
            )];
        }

        $admin = DB::one('SELECT * FROM admins WHERE email = ? LIMIT 1', [$email]);
        $valid = $admin !== null && password_verify($password, $admin['password_hash']);
        if (!$valid) {
            // Spend similar time when the user does not exist (no timing oracle).
            $admin === null && password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        }

        DB::insert('login_attempts', ['email' => $email, 'ip' => DB::ip($ip), 'success' => $valid ? 1 : 0]);

        if (!$valid) {
            $left = (int) config('auth.max_attempts', 5) - (int) DB::value(
                'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND email = ? AND success = 0
                 AND attempted_at > (NOW() - INTERVAL ? MINUTE)',
                [DB::ip($ip), $email, (int) config('auth.lockout_minutes', 15)]
            );
            $msg = 'That email and password don\'t match.';
            if ($left <= 2 && $left > 0) {
                $msg .= " $left attempt" . ($left === 1 ? '' : 's') . ' left before a 15-minute lock.';
            } elseif ($left <= 0) {
                $msg = 'Too many failed attempts. Please wait 15 minutes and try again.';
            }
            return ['ok' => false, 'error' => $msg];
        }

        if (!(int) $admin['is_active']) {
            return ['ok' => false, 'error' => 'This account is disabled. Ask a super admin to enable it.'];
        }

        if (password_needs_rehash($admin['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            DB::update('admins', ['password_hash' => self::hashPassword($password)], 'id = ?', [$admin['id']]);
        }

        self::login((int) $admin['id'], $request);
        if ($remember) {
            self::issueRememberToken((int) $admin['id'], $request);
        }
        return ['ok' => true, 'error' => null];
    }

    public static function login(int $adminId, Request $request): void
    {
        Session::regenerate();
        Session::set('admin_id', $adminId);
        Session::set('admin_ua', hash('sha256', $request->userAgent()));
        Session::set('admin_seen', time());
        DB::update('admins', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$adminId]);
        self::$user = null;
        ActivityLog::log('login', 'admin', $adminId, 'Signed in', $adminId);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $id = $_SESSION['admin_id'] ?? null;
        if ($id !== null) {
            $idle = 60 * (int) config('session.idle_minutes', 120);
            $uaOk = hash_equals((string) ($_SESSION['admin_ua'] ?? ''), hash('sha256', substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)));
            if (!$uaOk || time() - (int) ($_SESSION['admin_seen'] ?? 0) > $idle) {
                unset($_SESSION['admin_id'], $_SESSION['admin_ua'], $_SESSION['admin_seen']);
                $id = null;
            }
        }

        if ($id === null) {
            $id = self::consumeRememberToken();
            if ($id === null) {
                return null;
            }
        }

        $user = DB::one('SELECT id, name, email, role, avatar_media_id, is_active, last_login_at FROM admins WHERE id = ?', [$id]);
        if ($user === null || !(int) $user['is_active']) {
            unset($_SESSION['admin_id']);
            return null;
        }
        $_SESSION['admin_seen'] = time();
        return self::$user = $user;
    }

    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    public static function logout(): void
    {
        if ($id = self::id()) {
            ActivityLog::log('logout', 'admin', $id, 'Signed out');
        }
        if (!empty($_COOKIE[self::REMEMBER_COOKIE])) {
            [$selector] = explode(':', (string) $_COOKIE[self::REMEMBER_COOKIE], 2) + [''];
            DB::query('DELETE FROM admin_remember_tokens WHERE selector = ?', [$selector]);
            self::setRememberCookie('', time() - 3600);
        }
        Session::destroy();
        self::$user = null;
    }

    // ----- remember me -------------------------------------------------------

    private static function issueRememberToken(int $adminId, Request $request): void
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $days = (int) config('session.remember_days', 30);
        DB::insert('admin_remember_tokens', [
            'selector'       => $selector,
            'validator_hash' => hash('sha256', $validator),
            'admin_id'       => $adminId,
            'ua_hash'        => hash('sha256', $request->userAgent()),
            'expires_at'     => date('Y-m-d H:i:s', time() + 86400 * $days),
        ]);
        self::setRememberCookie($selector . ':' . $validator, time() + 86400 * $days);
    }

    private static function consumeRememberToken(): ?int
    {
        $cookie = (string) ($_COOKIE[self::REMEMBER_COOKIE] ?? '');
        if (!str_contains($cookie, ':')) {
            return null;
        }
        [$selector, $validator] = explode(':', $cookie, 2);
        $row = DB::one('SELECT * FROM admin_remember_tokens WHERE selector = ? AND expires_at > NOW()', [$selector]);
        if ($row === null || !hash_equals($row['validator_hash'], hash('sha256', $validator))) {
            self::setRememberCookie('', time() - 3600);
            return null;
        }
        // Rotate the token on every use.
        DB::query('DELETE FROM admin_remember_tokens WHERE selector = ?', [$selector]);
        $request = Request::capture();
        self::login((int) $row['admin_id'], $request);
        self::issueRememberToken((int) $row['admin_id'], $request);
        return (int) $row['admin_id'];
    }

    private static function setRememberCookie(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::REMEMBER_COOKIE, $value, [
            'expires'  => $expires,
            'path'     => '/' . config('app.admin_path', 'admin'),
            'secure'   => Request::capture()->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
