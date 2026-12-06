<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Env;
use App\Core\Migrator;
use App\Core\Settings;

/**
 * Install from zero (PLAN 23 Phase 1): requirements → .env + APP_KEY →
 * create database → migrations → first super admin → lock file.
 * Used by both scripts/install.php (CLI) and the /install browser screen.
 */
final class Installer
{
    public static function requirements(): array
    {
        return [
            ['label' => 'PHP 8.2 or newer', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'value' => PHP_VERSION],
            ['label' => 'PDO MySQL', 'ok' => extension_loaded('pdo_mysql')],
            ['label' => 'GD image library', 'ok' => extension_loaded('gd')],
            ['label' => 'AVIF encoding', 'ok' => SystemHealth::avif(), 'optional' => true],
            ['label' => 'WebP encoding', 'ok' => SystemHealth::webp()],
            ['label' => 'mbstring', 'ok' => extension_loaded('mbstring')],
            ['label' => 'intl', 'ok' => extension_loaded('intl')],
            ['label' => 'fileinfo', 'ok' => extension_loaded('fileinfo')],
            ['label' => 'openssl', 'ok' => extension_loaded('openssl')],
            ['label' => 'storage/ writable', 'ok' => is_writable(storage_path())],
            ['label' => 'public/media/ writable', 'ok' => is_writable(public_path('media'))],
            ['label' => '.env writable', 'ok' => is_file(base_path('.env')) ? is_writable(base_path('.env')) : is_writable(base_path())],
        ];
    }

    public static function requirementsMet(): bool
    {
        foreach (self::requirements() as $r) {
            if (!$r['ok'] && empty($r['optional'])) {
                return false;
            }
        }
        return true;
    }

    /** Make sure .env exists and has an APP_KEY. */
    public static function prepareEnv(): void
    {
        $env = base_path('.env');
        if (!is_file($env)) {
            copy(base_path('.env.example'), $env);
            Env::load($env);
        }
        if ((string) env('APP_KEY', '') === '') {
            Env::write($env, 'APP_KEY', 'base64:' . base64_encode(random_bytes(32)));
        }
    }

    /** Create the database if needed and run all migrations. Returns ran migrations. */
    public static function database(?callable $log = null): array
    {
        $name = (string) config('db.name');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new \RuntimeException('DB_NAME may only contain letters, numbers and underscores.');
        }
        $server = DB::connect('');
        $server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $ran = Migrator::run($log);
        Settings::clear();
        return $ran;
    }

    public static function hasAdmin(): bool
    {
        try {
            return (int) DB::value('SELECT COUNT(*) FROM admins') > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Validate and create the first super admin. Returns an error message or null. */
    public static function createAdmin(string $name, string $email, string $password): ?string
    {
        $name = trim($name);
        $email = mb_strtolower(trim($email));
        $min = (int) config('auth.min_password', 10);
        if (mb_strlen($name) < 2) {
            return 'Enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Enter a valid email address.';
        }
        if (mb_strlen($password) < $min) {
            return "The password needs at least $min characters.";
        }
        if (DB::value('SELECT id FROM admins WHERE email = ?', [$email]) !== null) {
            return 'An admin with this email already exists.';
        }
        $id = DB::insert('admins', [
            'name' => $name, 'email' => $email, 'password_hash' => Auth::hashPassword($password), 'role' => 'super_admin',
        ]);
        ActivityLog::log('create', 'admin', $id, "Installed the site and created super admin $name", $id);
        return null;
    }

    public static function lock(): void
    {
        file_put_contents(storage_path('installed.lock'), date('c') . PHP_EOL);
    }
}
