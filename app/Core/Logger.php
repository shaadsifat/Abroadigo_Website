<?php

declare(strict_types=1);

namespace App\Core;

/** Daily rotated log files in storage/logs, kept for 14 days (PLAN 17). */
final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function write(string $level, string $message, array $context = [], string $channel = 'app'): void
    {
        $dir = storage_path('logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s%s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ''
        );
        @file_put_contents($dir . '/' . $channel . '-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
        // Rotate roughly once per 100 writes to keep it cheap.
        if (random_int(1, 100) === 1) {
            self::rotate($dir);
        }
    }

    private static function rotate(string $dir): void
    {
        $cutoff = time() - 86400 * (int) config('logs.keep_days', 14);
        foreach (glob($dir . '/*.log') ?: [] as $file) {
            if (filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }
    }
}
