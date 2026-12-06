<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Migrator;

/** Server capability checks (PLAN 2 "AVIF capability check", 10.2 System Health). */
final class SystemHealth
{
    public static function avif(): bool
    {
        if (function_exists('imageavif')) {
            return true;
        }
        if (class_exists(\Imagick::class)) {
            return in_array('AVIF', \Imagick::queryFormats('AVIF'), true);
        }
        return false;
    }

    public static function webp(): bool
    {
        return function_exists('imagewebp') || (class_exists(\Imagick::class) && \Imagick::queryFormats('WEBP') !== []);
    }

    /** @return array<int, array{label:string, ok:bool, value:string, hint?:string, level?:string}> */
    public static function checks(): array
    {
        $ini = static fn (string $k) => (string) ini_get($k);
        $bytes = static function (string $v): int {
            $n = (int) $v;
            return match (strtolower(substr(trim($v), -1))) {
                'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n,
            };
        };
        $mysql = '—';
        try {
            $mysql = (string) DB::value('SELECT VERSION()');
        } catch (\Throwable) {
        }
        $free = @disk_free_space(base_path());
        $mediaSize = self::dirSize(public_path('media'));
        $cacheFiles = count(glob(storage_path('cache/pages/*.html')) ?: []);

        return [
            ['label' => 'PHP version', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'value' => PHP_VERSION, 'hint' => 'PHP 8.2 or newer is required.'],
            ['label' => 'Database', 'ok' => $mysql !== '—', 'value' => $mysql],
            ['label' => 'AVIF encoding', 'ok' => self::avif(), 'value' => self::avif() ? 'Available' : 'Not available',
             'hint' => 'AVIF encoding not available on this server — ask hosting to enable libavif for PHP GD, or Imagick with AVIF.'],
            ['label' => 'WebP encoding', 'ok' => self::webp(), 'value' => self::webp() ? 'Available' : 'Not available'],
            ['label' => 'Extensions', 'ok' => !self::missingExtensions(), 'value' => self::missingExtensions() ? 'Missing: ' . implode(', ', self::missingExtensions()) : 'All required present'],
            ['label' => 'OPcache', 'ok' => function_exists('opcache_get_status') && (bool) ini_get('opcache.enable'), 'value' => (bool) ini_get('opcache.enable') ? 'On' : 'Off', 'level' => 'warn',
             'hint' => 'Turn OPcache on for faster pages.'],
            ['label' => 'Upload limit', 'ok' => $bytes($ini('upload_max_filesize')) >= 12 * 1024 ** 2, 'value' => $ini('upload_max_filesize') . ' (post ' . $ini('post_max_size') . ')', 'level' => 'warn',
             'hint' => 'Set upload_max_filesize=12M and post_max_size=40M in php.ini.'],
            ['label' => 'Memory limit', 'ok' => $bytes($ini('memory_limit')) >= 256 * 1024 ** 2 || $ini('memory_limit') === '-1', 'value' => $ini('memory_limit'), 'level' => 'warn',
             'hint' => 'Image processing needs 256M or more (512M recommended).'],
            ['label' => 'Storage writable', 'ok' => is_writable(storage_path()) && is_writable(public_path('media')), 'value' => is_writable(storage_path()) ? 'Yes' : 'No'],
            ['label' => 'Pending migrations', 'ok' => Migrator::pending() === [], 'value' => Migrator::pending() ? implode(', ', Migrator::pending()) : 'None'],
            ['label' => 'Debug mode', 'ok' => !config('app.debug') || config('app.env') !== 'production', 'value' => config('app.debug') ? 'On' : 'Off', 'hint' => 'Turn APP_DEBUG off in production.'],
            ['label' => 'SMTP', 'ok' => (string) setting('email.smtp_host', '') !== '', 'value' => (string) setting('email.smtp_host', '') !== '' ? 'Configured' : 'Not configured — emails go to the log', 'level' => 'warn',
             'hint' => 'Set it up in Settings → Email / SMTP so lead notifications reach the office.'],
            ['label' => 'Disk free', 'ok' => true, 'value' => $free ? self::size((int) $free) : '—'],
            ['label' => 'Media folder', 'ok' => true, 'value' => self::size($mediaSize)],
            ['label' => 'Page cache', 'ok' => true, 'value' => $cacheFiles . ' cached page' . ($cacheFiles === 1 ? '' : 's')],
        ];
    }

    /** Short warnings for the dashboard. */
    public static function warnings(): array
    {
        $out = [];
        foreach (self::checks() as $c) {
            if (!$c['ok'] && isset($c['hint'])) {
                $out[] = ['label' => $c['label'], 'text' => $c['hint'], 'level' => $c['level'] ?? 'error'];
            }
        }
        return $out;
    }

    public static function missingExtensions(): array
    {
        $need = ['pdo_mysql', 'gd', 'fileinfo', 'mbstring', 'intl', 'openssl', 'zip', 'curl'];
        return array_values(array_filter($need, static fn ($e) => !extension_loaded($e)));
    }

    public static function size(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $n = (float) $bytes;
        while ($n >= 1024 && $i < 4) {
            $n /= 1024;
            $i++;
        }
        return ($i === 0 ? (string) $bytes : number_format($n, $n < 10 ? 1 : 0)) . ' ' . $units[$i];
    }

    private static function dirSize(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $size = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $size += $f->getSize();
        }
        return $size;
    }
}
