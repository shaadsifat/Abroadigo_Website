<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/** Square image popups (PLAN 19.2): targeting, dates, priority; one popup per page view. */
final class PopupService
{
    public const DEFAULT_EXCLUDED = ['contact', 'thank-you', 'privacy-policy', 'terms', 'disclaimer'];

    public static function all(): array
    {
        return DB::all('SELECT * FROM popups ORDER BY is_active DESC, priority DESC, id DESC');
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM popups WHERE id = ?', [$id]);
    }

    /** Slugs where no popup ever shows (Settings → Popups; defaults: contact, thank-you, legal pages). */
    public static function excluded(): array
    {
        $v = setting('popups.excluded', null);
        if ($v === null) {
            $list = self::DEFAULT_EXCLUDED;
        } elseif (is_array($v)) {
            $list = $v;
        } else {
            $list = json_decode((string) $v, true);
            $list = is_array($list) ? $list : preg_split('/[
,]+/', (string) $v);
        }
        return array_values(array_filter(array_map(static fn ($s) => trim((string) $s, " /"), $list), 'strlen'));
    }

    /** "/universities/x" → "universities/x"; "/" → "". */
    public static function norm(string $path): string
    {
        return trim(strtolower((string) parse_url($path, PHP_URL_PATH)), '/');
    }

    /** The popup for this path, or null. $override = a specific popup id (admin preview, ignores rules). */
    public static function forPath(string $path, ?int $override = null): ?array
    {
        if ($override) {
            return self::find($override);
        }
        $p = self::norm($path);
        foreach (self::excluded() as $ex) {
            if ($p === $ex || str_starts_with($p, $ex . '/')) {
                return null;
            }
        }
        $rows = DB::all('SELECT * FROM popups WHERE is_active = 1
                           AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at > NOW())
                         ORDER BY priority DESC, id DESC');
        foreach ($rows as $r) {
            if (self::matches($r, $p)) {
                return $r;
            }
        }
        return null;
    }

    private static function matches(array $r, string $p): bool
    {
        $pages = array_map([self::class, 'norm'], (array) (json_decode((string) $r['target_pages'], true) ?: []));
        return match ($r['target_mode']) {
            'home' => $p === '',
            'include' => in_array($p, $pages, true),
            'exclude' => !in_array($p, $pages, true),
            default => true,
        };
    }

    /** Client config for popup.js (no image URLs here — the <template> holds the picture). */
    public static function clientConfig(array $r, bool $preview = false): array
    {
        return [
            'id' => (int) $r['id'],
            'device' => $r['device'],
            'trigger' => $r['trigger_type'],
            'value' => max(0, (int) $r['trigger_value']),
            'freq' => $r['frequency'],
            'days' => max(1, (int) $r['frequency_days']),
            'v' => substr(md5((string) $r['updated_at']), 0, 6),
            'preview' => $preview,
        ];
    }

    public static function count(int $id, string $event): void
    {
        $col = ['impression' => 'impressions', 'click' => 'clicks', 'dismiss' => 'dismissals'][$event] ?? null;
        if ($col) {
            DB::query("UPDATE popups SET $col = $col + 1 WHERE id = ?", [$id]);
        }
    }
}
