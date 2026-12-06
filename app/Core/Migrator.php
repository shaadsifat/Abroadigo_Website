<?php

declare(strict_types=1);

namespace App\Core;

/** Runs database/migrations/*.sql in order, once each (tracked in `migrations`). */
final class Migrator
{
    /** @return string[] names of migrations that ran */
    public static function run(?callable $log = null): array
    {
        $pdo = DB::pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
            name VARCHAR(190) PRIMARY KEY,
            ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $done = array_column(DB::all('SELECT name FROM migrations'), 'name');
        $files = glob(base_path('database/migrations/*.sql')) ?: [];
        sort($files, SORT_NATURAL);

        $ran = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            foreach (self::split((string) file_get_contents($file)) as $statement) {
                $pdo->exec($statement);
            }
            DB::insert('migrations', ['name' => $name]);
            $ran[] = $name;
            $log && $log("  ✓ $name");
        }
        return $ran;
    }

    public static function pending(): array
    {
        try {
            $done = array_column(DB::all('SELECT name FROM migrations'), 'name');
        } catch (\Throwable) {
            $done = [];
        }
        $all = array_map('basename', glob(base_path('database/migrations/*.sql')) ?: []);
        return array_values(array_diff($all, $done));
    }

    /** Split a SQL file into statements (statements end with ";" at end of line). */
    private static function split(string $sql): array
    {
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
        $parts = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn ($s) => $s !== ''));
    }
}
