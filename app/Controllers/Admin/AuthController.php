<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\MailService;

/** Login, logout, forgot & reset password (PLAN 10.14). */
final class AuthController extends Controller
{
    private function screen(string $view, array $data = []): Response
    {
        return Response::html(View::render('admin/auth/' . $view, $data), 200, Response::CACHE_PRIVATE);
    }

    public function showLogin(Request $request): Response
    {
        return $this->screen('login');
    }

    public function login(Request $request): Response
    {
        $email = $request->str('email');
        $password = (string) ($request->post['password'] ?? '');

        if ($email === '' || $password === '') {
            Session::keepInput($request->post);
            return $this->back(admin_url('login'), 'error', 'Enter your email and password.');
        }

        $result = Auth::attempt($email, $password, $request, !empty($request->post['remember']));
        if (!$result['ok']) {
            Session::keepInput($request->post);
            Session::set('_login_error', $result['error']);
            return Response::redirect(admin_url('login'), 303);
        }

        $intended = (string) Session::get('_intended', '');
        Session::forget('_intended');
        $target = self::safeAdminPath($intended) ? $intended : admin_url();
        $name = explode(' ', (string) (Auth::user()['name'] ?? ''))[0];
        return $this->back($target, 'success', 'Welcome back' . ($name !== '' ? ", $name" : '') . '.');
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        \App\Core\Session::start($request->isSecure());
        return $this->back(admin_url('login'), 'success', 'You have signed out.');
    }

    public function showForgot(Request $request): Response
    {
        return $this->screen('forgot');
    }

    public function sendReset(Request $request): Response
    {
        $email = mb_strtolower($request->str('email'));
        $done = 'If that email belongs to an admin account, we have sent a reset link. It works for 30 minutes.';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::keepInput($request->post);
            return $this->back(admin_url('forgot-password'), 'error', 'Enter a valid email address.');
        }
        if (!RateLimiter::hit('reset:' . $request->ip(), 5, 3600)) {
            return $this->back(admin_url('forgot-password'), 'error', 'Too many reset requests. Please try again in an hour.');
        }

        $admin = DB::one('SELECT id, name, email FROM admins WHERE email = ? AND is_active = 1', [$email]);
        if ($admin !== null) {
            $token = bin2hex(random_bytes(32));
            DB::query('UPDATE password_resets SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL', [$admin['id']]);
            DB::insert('password_resets', [
                'admin_id'   => $admin['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 60 * (int) config('auth.reset_minutes', 30)),
            ]);
            $link = url(admin_url('reset-password/' . $token));
            MailService::send(
                $admin['email'],
                'Reset your Abroadigo admin password',
                View::render('admin/emails/reset', ['name' => $admin['name'], 'link' => $link])
            );
            ActivityLog::log('password_reset_requested', 'admin', (int) $admin['id'], 'Password reset requested', (int) $admin['id']);
        }

        Session::set('_reset_sent', $email);
        return $this->back(admin_url('forgot-password'), 'success', $done);
    }

    private function findReset(string $token): ?array
    {
        return DB::one(
            'SELECT r.id, r.admin_id, a.email FROM password_resets r JOIN admins a ON a.id = r.admin_id
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW() AND a.is_active = 1',
            [hash('sha256', $token)]
        );
    }

    public function showReset(Request $request, string $token): Response
    {
        return $this->screen('reset', ['token' => $token, 'valid' => $this->findReset($token) !== null]);
    }

    public function reset(Request $request, string $token): Response
    {
        $row = $this->findReset($token);
        if ($row === null) {
            return $this->back(admin_url('forgot-password'), 'error', 'This reset link has expired. Request a new one.');
        }
        $password = (string) ($request->post['password'] ?? '');
        $confirm = (string) ($request->post['password_confirm'] ?? '');
        $min = (int) config('auth.min_password', 10);

        $error = match (true) {
            mb_strlen($password) < $min => "Use at least $min characters.",
            $password !== $confirm      => 'The two passwords don\'t match.',
            default                     => null,
        };
        if ($error !== null) {
            return $this->back(admin_url('reset-password/' . $token), 'error', $error);
        }

        DB::transaction(static function () use ($row, $password): void {
            DB::update('admins', ['password_hash' => Auth::hashPassword($password)], 'id = ?', [$row['admin_id']]);
            DB::query('UPDATE password_resets SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL', [$row['admin_id']]);
            DB::query('DELETE FROM admin_remember_tokens WHERE admin_id = ?', [$row['admin_id']]);
        });
        ActivityLog::log('password_reset', 'admin', (int) $row['admin_id'], 'Password changed via reset link', (int) $row['admin_id']);
        return $this->back(admin_url('login'), 'success', 'Your password is updated. Sign in with the new one.');
    }

    /** Only redirect back to paths inside the admin (prevents open redirects). */
    private static function safeAdminPath(string $path): bool
    {
        $base = admin_url();
        return $path !== '' && ($path === $base || str_starts_with($path, $base . '/'))
            && !str_contains($path, '//') && !str_contains($path, '/logout');
    }
}
