<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Settings from the `settings` table, cached as a PHP file in
 * storage/cache/settings.php (regenerated on save — PLAN 15.8).
 * Keys use "group.key", e.g. setting('contact.whatsapp_display').
 */
final class Settings
{
    private static ?array $cache = null;

    private static function file(): string
    {
        return storage_path('cache/settings.php');
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $file = self::file();
        if (is_file($file)) {
            $data = include $file;
            if (is_array($data)) {
                return self::$cache = $data;
            }
        }
        return self::$cache = self::rebuild();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $all = self::all();
        } catch (\Throwable) {
            return $default; // database not installed yet
        }
        $value = $all[$key] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }

    /** All keys of one group without the prefix. */
    public static function group(string $group): array
    {
        $out = [];
        foreach (self::all() as $k => $v) {
            if (str_starts_with($k, $group . '.')) {
                $out[substr($k, strlen($group) + 1)] = $v;
            }
        }
        return $out;
    }

    /** Save many values: ['general.site_name' => '…']. Types come from existing rows. */
    public static function save(array $values): void
    {
        DB::transaction(static function () use ($values): void {
            foreach ($values as $full => $value) {
                [$group, $key] = explode('.', $full, 2);
                $type = DB::value('SELECT `type` FROM settings WHERE `group` = ? AND `key` = ?', [$group, $key]) ?? 'text';
                $stored = match ($type) {
                    'json'  => is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'bool'  => $value ? '1' : '0',
                    default => (string) $value,
                };
                DB::query(
                    'INSERT INTO settings (`group`, `key`, `value`, `type`) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                    [$group, $key, $stored, $type]
                );
            }
        });
        self::clear();
    }

    public static function clear(): void
    {
        self::$cache = null;
        @unlink(self::file());
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate(self::file(), true);
        }
    }

    public static function rebuild(): array
    {
        $data = [];
        foreach (DB::all('SELECT `group`, `key`, `value`, `type` FROM settings') as $row) {
            $data[$row['group'] . '.' . $row['key']] = match ($row['type']) {
                'bool'   => $row['value'] === '1',
                'number' => is_numeric($row['value']) ? $row['value'] + 0 : null,
                'json'   => json_decode((string) $row['value'], true),
                default  => $row['value'],
            };
        }
        $dir = dirname(self::file());
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $tmp = self::file() . '.' . bin2hex(random_bytes(4));
        file_put_contents($tmp, "<?php\n// Generated from the settings table. Do not edit.\nreturn " . var_export($data, true) . ";\n");
        rename($tmp, self::file());
        return $data;
    }
}
