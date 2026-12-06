<?php

declare(strict_types=1);

namespace App\Core;

/** Minimal .env loader (KEY=value, # comments, optional quotes). */
final class Env
{
    private static array $vars = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
                $quote = $value[0];
                $end = strpos($value, $quote, 1);
                $value = $end === false ? substr($value, 1) : substr($value, 1, $end - 1);
            } else {
                // Strip inline comments: VALUE   # comment
                $value = trim((string) preg_replace('/\s+#.*$/', '', $value));
            }
            self::$vars[$key] = $value;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$vars)) {
            return self::$vars[$key];
        }
        $server = getenv($key);
        return $server !== false ? $server : $default;
    }

    /** Write/replace one key in the .env file (used by the installer). */
    public static function write(string $file, string $key, string $value): void
    {
        $content = is_file($file) ? (string) file_get_contents($file) : '';
        $line = $key . '=' . $value;
        if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $content)) {
            $content = (string) preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', addcslashes($line, '\\$'), $content);
        } else {
            $content = rtrim($content) . PHP_EOL . $line . PHP_EOL;
        }
        file_put_contents($file, $content);
        self::$vars[$key] = $value;
    }
}
