<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Public read model for universities, study levels and fields (PLAN 6.5–6.8, 19.9 compare).
 * Only published / visible rows. Shapes are what the public views and the filter JSON need.
 */
final class Catalog
{
    private static ?array $unis = null;

    /** Every published university with level / field ids (for cards, filters and compare). */
    public static function universities(): array
    {
        if (self::$unis !== null) {
            return self::$unis;
        }
        $rows = DB::all("SELECT id, slug, name, short_name, city, state, country, card_excerpt, logo_media_id, card_media_id, cover_media_id,
                                is_featured, featured_order, sort_order
                           FROM universities WHERE status = 'published' ORDER BY sort_order, name");
        $lv = [];
        foreach (DB::all('SELECT ul.university_id, ul.level_id FROM university_levels ul JOIN programme_levels l ON l.id = ul.level_id AND l.is_visible = 1 ORDER BY l.sort_order') as $r) {
            $lv[(int) $r['university_id']][] = (int) $r['level_id'];
        }
        $fd = [];
        foreach (DB::all('SELECT uf.university_id, uf.field_id FROM university_fields uf JOIN study_fields f ON f.id = uf.field_id AND f.is_visible = 1 ORDER BY f.sort_order') as $r) {
            $fd[(int) $r['university_id']][] = (int) $r['field_id'];
        }
        foreach ($rows as &$u) {
            $u['id'] = (int) $u['id'];
            $u['levels'] = $lv[$u['id']] ?? [];
            $u['fields'] = $fd[$u['id']] ?? [];
            $u['monogram'] = SiteData::monogram($u);
        }
        return self::$unis = $rows;
    }

    public static function levels(): array
    {
        return DB::all('SELECT * FROM programme_levels WHERE is_visible = 1 ORDER BY sort_order, id');
    }

    public static function fields(): array
    {
        return DB::all('SELECT * FROM study_fields WHERE is_visible = 1 ORDER BY sort_order, id');
    }

    /** id => name maps of visible levels / fields. */
    public static function levelNames(): array
    {
        return array_column(SiteData::levels(), 'name', 'id');
    }

    public static function fieldNames(): array
    {
        return array_column(SiteData::fields(), 'name', 'id');
    }

    /** Distinct cities of published universities (city filter). */
    public static function cities(): array
    {
        $c = array_values(array_unique(array_filter(array_map(static fn ($u) => trim((string) $u['city']), self::universities()))));
        sort($c, SORT_NATURAL | SORT_FLAG_CASE);
        return $c;
    }

    /**
     * Server-side filter (no-JS fallback and the first render) — the same rules as unis.js.
     * $q: q (text), level[] (ids), field[] (ids), city, sort (az|featured)
     */
    public static function filter(array $q): array
    {
        $text = mb_strtolower(trim((string) ($q['q'] ?? '')));
        $levels = array_map('intval', (array) ($q['level'] ?? []));
        $fields = array_map('intval', (array) ($q['field'] ?? []));
        $city = trim((string) ($q['city'] ?? ''));
        $out = array_values(array_filter(self::universities(), static function ($u) use ($text, $levels, $fields, $city) {
            if ($text !== '' && !str_contains(mb_strtolower($u['name'] . ' ' . $u['short_name'] . ' ' . $u['city'] . ' ' . $u['state']), $text)) {
                return false;
            }
            if ($levels && !array_intersect($levels, $u['levels'])) {
                return false;
            }
            if ($fields && !array_intersect($fields, $u['fields'])) {
                return false;
            }
            return $city === '' || strcasecmp((string) $u['city'], $city) === 0;
        }));
        if (($q['sort'] ?? '') === 'featured') {
            usort($out, static fn ($a, $b) => [$b['is_featured'], $a['featured_order'] ?: 999, $a['name']] <=> [$a['is_featured'], $b['featured_order'] ?: 999, $b['name']]);
        } elseif (($q['sort'] ?? '') === 'az') {
            usort($out, static fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        }
        return $out;
    }

    public static function forLevel(int $id): array
    {
        return array_values(array_filter(self::universities(), static fn ($u) => in_array($id, $u['levels'], true)));
    }

    public static function forField(int $id): array
    {
        return array_values(array_filter(self::universities(), static fn ($u) => in_array($id, $u['fields'], true)));
    }

    /** Up to $n published universities in the same city, then sharing a level (PLAN 6.8 §13). */
    public static function related(array $u, int $n = 3): array
    {
        $scored = [];
        foreach (self::universities() as $o) {
            if ($o['id'] === (int) $u['id']) {
                continue;
            }
            $score = ($u['city'] && strcasecmp((string) $o['city'], (string) $u['city']) === 0 ? 10 : 0)
                + count(array_intersect($o['levels'], $u['levels'] ?? [])) + count(array_intersect($o['fields'], $u['fields'] ?? []));
            $scored[] = [$score, $o['is_featured'], $o];
        }
        usort($scored, static fn ($a, $b) => [$b[0], $b[1]] <=> [$a[0], $a[1]]);
        return array_map(static fn ($s) => $s[2], array_slice($scored, 0, $n));
    }

    /** Compare rows for up to 3 slugs (PLAN 19.9). */
    public static function compare(array $slugs): array
    {
        $slugs = array_slice(array_values(array_unique(array_filter($slugs, static fn ($s) => is_string($s) && preg_match('/^[a-z0-9-]{1,160}$/', $s)))), 0, 3);
        if (!$slugs) {
            return [];
        }
        $in = implode(',', array_fill(0, count($slugs), '?'));
        $rows = DB::all("SELECT * FROM universities WHERE status = 'published' AND slug IN ($in)", $slugs);
        $bySlug = array_column($rows, null, 'slug');
        $levels = self::levelNames();
        $fields = self::fieldNames();
        $out = [];
        foreach ($slugs as $s) {
            if (!isset($bySlug[$s])) {
                continue;
            }
            $u = $bySlug[$s];
            $id = (int) $u['id'];
            $pub = array_values(array_filter(self::universities(), static fn ($x) => $x['id'] === $id))[0] ?? ['levels' => [], 'fields' => []];
            $u['level_names'] = array_values(array_intersect_key($levels, array_flip($pub['levels'])));
            $u['field_names'] = array_values(array_intersect_key($fields, array_flip($pub['fields'])));
            $u['intake_list'] = EntityService::jsonList($u['intakes']);
            $u['facility_list'] = EntityService::jsonList($u['facilities']);
            $u['programme_count'] = (int) DB::value('SELECT COUNT(*) FROM university_programmes WHERE university_id = ?', [$id]);
            $u['monogram'] = SiteData::monogram($u);
            $out[] = $u;
        }
        return $out;
    }
}
