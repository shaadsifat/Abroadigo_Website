<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;

/**
 * Universities, study levels and fields of study (PLAN 6.5–6.8, 10.5): one generic
 * read / validate / save / revisions / preview service driven by app/config/entities.php.
 * State shape (same as the page editor): ['page' => fields + status, 'seo' => SEO panel].
 */
final class EntityService
{
    public const MAX_REVISIONS = 20;
    public const MONTHS = ['1' => 'January', '2' => 'February', '3' => 'March', '4' => 'April', '5' => 'May', '6' => 'June',
        '7' => 'July', '8' => 'August', '9' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'];

    private static ?array $defs = null;

    /** All entity definitions with runtime option lists filled in. */
    public static function defs(): array
    {
        if (self::$defs !== null) {
            return self::$defs;
        }
        $levels = array_column(DB::all('SELECT id, name FROM programme_levels ORDER BY sort_order, id'), 'name', 'id');
        $fields = array_column(DB::all('SELECT id, name FROM study_fields ORDER BY sort_order, id'), 'name', 'id');
        $lists = [
            '@levels' => $levels, '@fields' => $fields,
            '@levels_any' => ['' => '— Level —'] + $levels, '@fields_any' => ['' => '— Field —'] + $fields,
            '@levels_general' => ['general' => 'All levels (general)'] + $levels,
            '@months' => self::MONTHS,
            '@categories' => ['' => '— No category —'] + array_column(DB::all('SELECT id, name FROM post_categories ORDER BY sort_order, id'), 'name', 'id'),
            '@authors' => ['' => '— No author —'] + array_column(DB::all('SELECT id, name FROM authors ORDER BY sort_order, id'), 'name', 'id'),
            '@posts' => ['' => '— The newest post —'] + array_map(static fn ($t) => mb_strimwidth(pt($t), 0, 70, '…'), array_column(DB::all('SELECT id, title FROM posts ORDER BY published_at DESC, id DESC LIMIT 300'), 'title', 'id')),
        ];
        $fill = static function (array $fields) use (&$fill, $lists): array {
            foreach ($fields as &$f) {
                if (is_string($f['options'] ?? null)) {
                    $f['options'] = array_combine(array_map('strval', array_keys($lists[$f['options']])), array_values($lists[$f['options']]));
                }
                if (!empty($f['fields'])) {
                    $f['fields'] = $fill($f['fields']);
                }
            }
            return $fields;
        };
        $defs = require base_path('app/config/entities.php');
        foreach ($defs as $type => &$d) {
            $d['type'] = $type;
            foreach ($d['tabs'] as &$tab) {
                $tab['fields'] = $fill($tab['fields']);
            }
        }
        return self::$defs = $defs;
    }

    public static function def(string $type): ?array
    {
        return self::defs()[$type] ?? null;
    }

    /** Flat list of top-level fields (all tabs). */
    public static function fields(array $def): array
    {
        return array_merge(...array_values(array_map(static fn ($t) => $t['fields'], $def['tabs'])));
    }

    public static function find(string $type, int $id): ?array
    {
        $def = self::def($type);
        $row = $def ? DB::one("SELECT * FROM {$def['table']} WHERE id = ?", [$id]) : null;
        if ($row) {
            $row['name'] ??= $row[$def['title_key']]; // one display name for every type
        }
        return $row;
    }

    public static function url(array $def, array $row): string
    {
        return '/' . $def['public'] . $row['slug'];
    }

    public static function isLive(array $def, array $row): bool
    {
        if ($def['status'] !== 'status') {
            return (bool) $row['is_visible'];
        }
        if (!empty($def['schedule'])) {
            return Blog::isLivePost($row);
        }
        return $row['status'] === 'published';
    }

    /** "Y-m-d H:i:s" (or '') from a datetime-local value; null when it cannot be read. */
    public static function parseDateTime(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') {
            return '';
        }
        $d = \DateTime::createFromFormat('Y-m-d\TH:i', $v) ?: \DateTime::createFromFormat('Y-m-d H:i:s', $v) ?: \DateTime::createFromFormat('Y-m-d H:i', $v);
        return $d ? $d->format('Y-m-d H:i:00') : null;
    }

    public static function inputDateTime(?string $dt): string
    {
        return $dt ? date('Y-m-d\TH:i', (int) strtotime($dt)) : '';
    }

    // ------------------------------------------------------------------ read

    public static function state(string $type, int $id): ?array
    {
        $def = self::def($type);
        $row = self::find($type, $id);
        if (!$def || !$row) {
            return null;
        }
        $p = [];
        foreach (self::fields($def) as $f) {
            $k = $f['key'];
            $store = $f['store'] ?? 'column';
            $p[$k] = match ($store) {
                'json' => self::jsonList($row[$k] ?? null),
                'lines' => implode("\n", self::jsonList($row[$k] ?? null)),
                'pivot' => array_map('strval', array_column(DB::all("SELECT {$f['pivot'][2]} AS v FROM {$f['pivot'][0]} WHERE {$f['pivot'][1]} = ?", [$id]), 'v')),
                'gallery' => array_map(static fn ($r) => ['image' => (int) $r['media_id']], DB::all('SELECT media_id FROM university_gallery WHERE university_id = ? ORDER BY sort_order', [$id])),
                'programmes' => array_map(static fn ($r) => [
                    'name' => (string) $r['name'], 'level_id' => (string) ($r['level_id'] ?? ''), 'field_id' => (string) ($r['field_id'] ?? ''),
                    'duration' => (string) ($r['duration'] ?? ''), 'note' => (string) ($r['note'] ?? ''),
                ], DB::all('SELECT * FROM university_programmes WHERE university_id = ? ORDER BY sort_order, id', [$id])),
                'faqs' => array_map(static fn ($r) => ['q' => (string) $r['question'], 'a' => (string) $r['answer']],
                    DB::all('SELECT question, answer FROM faqs WHERE scope_type = ? AND scope_id = ? ORDER BY sort_order, id', [$def['faq_scope'], $id])),
                'tags' => implode(', ', array_column(DB::all('SELECT t.name FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name', [$id]), 'name')),
                default => match ($f['type']) {
                    'toggle' => (bool) ($row[$k] ?? false),
                    'image', 'file' => !empty($row[$k]) ? (int) $row[$k] : null,
                    'datetime' => self::inputDateTime($row[$k] ?? null),
                    'slug' => (string) $row['slug'],
                    default => (string) ($row[$k] ?? ''),
                },
            };
        }
        // Old rows: entry requirements may be plain HTML (one block for all levels).
        if ($type === 'university' && !is_array(json_decode((string) ($row['entry_requirements'] ?? ''), true)) && trim((string) $row['entry_requirements']) !== '') {
            $p['entry_requirements'] = [['level' => 'general', 'body' => (string) $row['entry_requirements']]];
        }
        if (!empty($def['schedule'])) {
            $p['status'] = in_array($row['status'], ['draft', 'scheduled', 'published'], true) ? $row['status'] : 'draft';
            if ($p['status'] === 'scheduled' && self::isLive($def, $row)) {
                $p['status'] = 'published'; // its time has come
            }
            $p['published_at'] = self::inputDateTime($row['published_at'] ?? null);
        } else {
            $p['status'] = self::isLive($def, $row) ? 'published' : 'draft';
        }
        $seo = PageService::seoArray($row['seo_id'] ? DB::one('SELECT * FROM seo_meta WHERE id = ?', [(int) $row['seo_id']]) : null);
        return ['page' => $p, 'seo' => $seo];
    }

    public static function jsonList(mixed $v): array
    {
        $a = is_string($v) ? json_decode($v, true) : $v;
        return is_array($a) ? array_values($a) : [];
    }

    // ------------------------------------------------------------------ validate

    /** @return array{0: array, 1: array<string,string>, 2: array<string,string>} */
    public static function validate(string $type, array $row, array $in): array
    {
        $def = self::def($type);
        $p = (array) ($in['page'] ?? []);
        $plain = array_values(array_filter(self::fields($def), static fn ($f) => $f['type'] !== 'slug'));
        [$data, $errors, $warnings] = Sections::cleanSet($plain, $p, 'page.');

        $title = $data[$def['title_key']] ?? '';
        if ($title === '') {
            $errors['page.' . $def['title_key']] = 'This cannot be empty.';
        }
        $slug = strtolower(trim((string) ($p['slug'] ?? '')));
        if ($slug === '') {
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
        }
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 160) {
            $errors['page.slug'] = 'Use lowercase letters, numbers and single hyphens only.';
        } elseif (in_array($slug, ['compare', 'new', 'featured'], true)) {
            $errors['page.slug'] = 'This address is reserved. Choose another.';
        } elseif (DB::value("SELECT id FROM {$def['table']} WHERE slug = ? AND id <> ?", [$slug, (int) $row['id']])) {
            $errors['page.slug'] = 'Another ' . strtolower($def['label']) . ' already uses this address.';
        }
        $data['slug'] = $slug;

        // Field-specific checks
        foreach (['official_url', 'map_url'] as $k) {
            if (($data[$k] ?? '') !== '' && !preg_match('#^https?://[^\s"<>]+$#i', $data[$k])) {
                $errors["page.$k"] = 'Use a full web address starting with https://';
            }
        }
        if (($data['map_url'] ?? '') !== '' && !preg_match('#^https://(www\.)?(google\.[a-z.]+/maps|maps\.google\.[a-z.]+|maps\.app\.goo\.gl|goo\.gl/maps)#i', $data['map_url'])) {
            $warnings['page.map_url'] = 'This does not look like a Google Maps link — the map button may not work.';
        }
        if (($data['established_year'] ?? '') !== '' && (!ctype_digit($data['established_year']) || (int) $data['established_year'] < 1800 || (int) $data['established_year'] > (int) date('Y'))) {
            $errors['page.established_year'] = 'Use a four-digit year, e.g. 1997.';
        }
        foreach (['map_lat' => 90, 'map_lng' => 180] as $k => $lim) {
            if (($data[$k] ?? '') !== '' && (!is_numeric($data[$k]) || abs((float) $data[$k]) > $lim)) {
                $errors["page.$k"] = 'Use decimal degrees, e.g. 3.0644.';
            }
        }
        // Column length limits that are tighter than the shared rules
        $limits = [
            'name' => match ($type) { 'field' => 50, 'level', 'post_category', 'tag' => 40, 'author' => 60, default => 100 },
            'title' => match ($type) { 'post' => 90, 'notice' => 100, default => 60 },
            'excerpt' => $type === 'notice' ? 160 : 200,
            'summary' => 200, 'whatsapp_text' => 200, 'short_name' => 20, 'typical_duration' => 60, 'short_text' => 140, 'subtitle' => 90,
            'page_title' => 65, 'description' => 200, 'bio' => 300, 'role_title' => 80, 'event_location' => 160, 'cover_caption' => 160,
        ];
        foreach ($limits as $k => $max) {
            if (isset($data[$k]) && is_string($data[$k]) && mb_strlen($data[$k]) > $max && !isset($errors["page.$k"])) {
                $errors["page.$k"] = "Keep this under $max characters.";
            }
        }
        if ($type === 'university') {
            $data['programmes'] = array_values(array_filter($data['programmes'] ?? [], static fn ($r) => trim($r['name']) !== ''));
            $data['facilities'] = array_values(array_filter($data['facilities'] ?? [], static fn ($r) => trim($r['label']) !== ''));
            $data['intakes'] = array_values(array_filter($data['intakes'] ?? [], static fn ($r) => $r['month'] !== ''));
            $data['gallery'] = array_values(array_filter($data['gallery'] ?? [], static fn ($r) => !empty($r['image'])));
            $data['entry_requirements'] = array_values(array_filter($data['entry_requirements'] ?? [], static fn ($r) => trim(strip_tags($r['body'])) !== ''));
            if ($data['is_featured'] && !$data['card_excerpt']) {
                $warnings['page.card_excerpt'] = 'Featured universities show this text on the home page.';
            }
        }
        if ($type === 'service') {
            $data['included'] = array_values(array_filter($data['included'] ?? [], static fn ($r) => trim($r['text']) !== ''));
            $data['how_it_works'] = array_values(array_filter($data['how_it_works'] ?? [], static fn ($r) => trim($r['title']) !== '' || trim($r['text']) !== ''));
            if (($data['summary'] ?? '') === '') {
                $errors['page.summary'] = 'Add a short summary — it is shown on the service card.';
            }
        }
        if ($type === 'post') {
            $tags = array_values(array_unique(array_filter(array_map(static fn ($t) => trim(preg_replace('/\s+/u', ' ', $t) ?? ''), explode(',', (string) ($data['tags'] ?? ''))), static fn ($t) => $t !== '')));
            if (count($tags) > 10) {
                $errors['page.tags'] = 'Use at most 10 tags.';
            }
            foreach ($tags as $t) {
                if (mb_strlen($t) > 40) {
                    $errors['page.tags'] = 'Each tag must stay under 40 characters.';
                }
            }
            $data['tags'] = implode(', ', $tags);
            if (($data['excerpt'] ?? '') === '') {
                $warnings['page.excerpt'] = 'Add an excerpt — it is shown on the post card.';
            }
        }
        if ($type === 'notice') {
            if ($data['type'] === 'event' && ($data['event_starts_at'] ?? '') === '') {
                $warnings['page.event_starts_at'] = 'Events without a date are not listed on the Events page.';
            }
            if (($data['event_ends_at'] ?? '') !== '' && ($data['event_starts_at'] ?? '') !== '' && $data['event_ends_at'] < $data['event_starts_at']) {
                $errors['page.event_ends_at'] = 'The end must be after the start.';
            }
            if ($data['show_in_bar'] && ($data['expires_at'] ?? '') === '') {
                $warnings['page.expires_at'] = 'Tip: set an expiry date so the announcement bar clears itself.';
            }
        }
        if (isset($data['faqs'])) {
            $data['faqs'] = array_values(array_filter($data['faqs'], static fn ($r) => trim($r['q']) !== '' && trim($r['a']) !== ''));
        }
        if (!empty($def['schedule'])) {
            $status = in_array($p['status'] ?? '', ['draft', 'scheduled', 'published'], true) ? $p['status'] : 'draft';
            $when = self::parseDateTime((string) ($p['published_at'] ?? ''));
            if ($when === null) {
                $errors['page.published_at'] = 'Pick a date and time.';
                $when = '';
            }
            if ($status === 'scheduled' && ($when === '' || strtotime($when) <= time())) {
                $errors['page.published_at'] = 'To schedule, pick a date and time in the future.';
            }
            if ($status === 'published' && $when !== '' && strtotime($when) > time()) {
                $status = 'scheduled'; // a future date always means scheduled
            }
            $data['status'] = $status;
            $data['published_at'] = $when;
        } else {
            $data['status'] = ($p['status'] ?? '') === 'published' ? 'published' : 'draft';
        }

        [$seo, $seoErrors] = self::cleanSeo((array) ($in['seo'] ?? []), (int) ($row['seo_id'] ?? 0));
        return [['page' => $data, 'seo' => $seo], $errors + $seoErrors, $warnings];
    }

    /** SEO panel values (PLAN 10.11) — same rules as pages. */
    public static function cleanSeo(array $s, int $seoId): array
    {
        $rules = Sections::rules();
        $errors = [];
        $seo = [];
        foreach (['meta_title', 'meta_description', 'og_title', 'og_description'] as $k) {
            $v = trim(preg_replace('/\s+/u', ' ', (string) ($s[$k] ?? '')) ?? '');
            $max = $rules[$k]['max'] ?? 200;
            if (mb_strlen($v) > $max) {
                $errors["seo.$k"] = "Keep this under $max characters.";
            }
            $seo[$k] = $v;
        }
        $seo['focus_keyword'] = mb_substr(trim((string) ($s['focus_keyword'] ?? '')), 0, 80);
        $canon = trim((string) ($s['canonical_url'] ?? ''));
        if ($canon !== '' && !preg_match('#^https?://[^\s"<>]+$#i', $canon)) {
            $errors['seo.canonical_url'] = 'A canonical URL must be a full address starting with https://';
        }
        $seo['canonical_url'] = $canon;
        $og = is_numeric($s['og_media_id'] ?? null) ? (int) $s['og_media_id'] : null;
        $seo['og_media_id'] = $og && DB::value('SELECT id FROM media WHERE id = ?', [$og]) ? $og : null;
        $seo['robots_index'] = filter_var($s['robots_index'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $seo['robots_follow'] = filter_var($s['robots_follow'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $schema = trim((string) ($s['schema_extra'] ?? ''));
        if (!Auth::hasRole('super_admin')) {
            $schema = $seoId ? (string) DB::value('SELECT schema_extra FROM seo_meta WHERE id = ?', [$seoId]) : '';
        } elseif ($schema !== '') {
            json_decode($schema);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors['seo.schema_extra'] = 'This is not valid JSON: ' . json_last_error_msg() . '.';
            }
        }
        $seo['schema_extra'] = $schema;
        return [$seo, $errors];
    }

    // ------------------------------------------------------------------ save

    public static function save(string $type, int $id, array $state, string $note = 'Saved'): void
    {
        $def = self::def($type);
        $row = self::find($type, $id);
        $before = self::state($type, $id);
        $p = $state['page'];

        DB::transaction(static function () use ($def, $type, $id, $row, $state, $before, $note, $p): void {
            if ($before && json_encode($before) !== json_encode(self::normalise($state, $before))) {
                self::revision($type, $id, $before, $note);
            }
            $seoId = self::saveSeo((int) $row['seo_id'], $state['seo']);
            $cols = ['slug' => $p['slug'], 'seo_id' => $seoId, 'updated_by' => Auth::id(), 'updated_at' => date('Y-m-d H:i:s')];
            if (!empty($def['schedule'])) {
                $cols['status'] = $p['status'];
                $cols['published_at'] = $p['published_at'] !== '' ? $p['published_at'] : ($p['status'] === 'draft' ? ($row['published_at'] ?? null) : date('Y-m-d H:i:s'));
            } elseif ($def['status'] === 'status') {
                $cols['status'] = $p['status'];
            } else {
                $cols['is_visible'] = $p['status'] === 'published' ? 1 : 0;
            }
            foreach (self::fields($def) as $f) {
                $k = $f['key'];
                $store = $f['store'] ?? 'column';
                if ($f['type'] === 'slug') {
                    continue;
                }
                if ($store === 'json') {
                    $cols[$k] = json_encode($p[$k], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                } elseif ($store === 'lines') {
                    $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $p[$k])), static fn ($l) => $l !== ''));
                    $cols[$k] = json_encode($lines, JSON_UNESCAPED_UNICODE);
                } elseif ($store === 'column') {
                    $v = $p[$k];
                    $cols[$k] = match ($f['type']) {
                        'toggle' => (int) $v,
                        'image', 'file' => $v ?: null,
                        'datetime' => $v !== '' ? $v : null,
                        default => $v === '' && (str_ends_with($k, '_id') || in_array($k, ['established_year', 'map_lat', 'map_lng', 'institution_type', 'city', 'state'], true)) ? null : $v,
                    };
                }
            }
            if ($type === 'post') {
                [, $toc] = Blog::article((string) $p['body']);
                $cols['reading_minutes'] = Blog::readingMinutes((string) $p['body']);
                $cols['toc'] = json_encode($toc, JSON_UNESCAPED_UNICODE);
            }
            if ($type === 'university') {
                if ($p['is_featured'] && !$row['is_featured']) {
                    $cols['featured_order'] = (int) DB::value('SELECT COALESCE(MAX(featured_order), 0) + 1 FROM universities WHERE is_featured = 1');
                }
            }
            DB::update($def['table'], $cols, 'id = ?', [$id]);

            foreach (self::fields($def) as $f) {
                $store = $f['store'] ?? 'column';
                $v = $p[$f['key']] ?? null;
                if ($store === 'pivot') {
                    [$tbl, $own, $other] = $f['pivot'];
                    DB::query("DELETE FROM $tbl WHERE $own = ?", [$id]);
                    foreach ($v as $oid) {
                        DB::query("INSERT IGNORE INTO $tbl ($own, $other) VALUES (?, ?)", [$id, (int) $oid]);
                    }
                } elseif ($store === 'gallery') {
                    DB::query('DELETE FROM university_gallery WHERE university_id = ?', [$id]);
                    DB::query("DELETE FROM media_usage WHERE entity_type = ? AND entity_id = ? AND field_key LIKE 'gallery%'", [$type, $id]);
                    foreach ($v as $i => $g) {
                        DB::query('INSERT IGNORE INTO university_gallery (university_id, media_id, sort_order) VALUES (?, ?, ?)', [$id, (int) $g['image'], $i]);
                        ImageService::track($type, $id, 'gallery.' . $i, (int) $g['image']);
                    }
                } elseif ($store === 'programmes') {
                    DB::query('DELETE FROM university_programmes WHERE university_id = ?', [$id]);
                    foreach ($v as $i => $r) {
                        DB::insert('university_programmes', [
                            'university_id' => $id, 'name' => $r['name'], 'level_id' => $r['level_id'] !== '' ? (int) $r['level_id'] : null,
                            'field_id' => $r['field_id'] !== '' ? (int) $r['field_id'] : null, 'duration' => $r['duration'] ?: null,
                            'note' => $r['note'] ?: null, 'sort_order' => $i,
                        ]);
                    }
                } elseif ($store === 'tags') {
                    DB::query('DELETE FROM post_tags WHERE post_id = ?', [$id]);
                    foreach (array_filter(array_map('trim', explode(',', (string) $v))) as $name) {
                        $tslug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'tag';
                        $tid = (int) DB::value('SELECT id FROM tags WHERE slug = ? OR name = ?', [$tslug, $name]);
                        if (!$tid) {
                            $tid = DB::insert('tags', ['name' => $name, 'slug' => $tslug, 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
                        }
                        DB::query('INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)', [$id, $tid]);
                    }
                } elseif ($store === 'faqs') {
                    DB::query('DELETE FROM faqs WHERE scope_type = ? AND scope_id = ?', [$def['faq_scope'], $id]);
                    foreach ($v as $i => $r) {
                        DB::insert('faqs', ['question' => $r['q'], 'answer' => $r['a'], 'scope_type' => $def['faq_scope'], 'scope_id' => $id, 'sort_order' => $i, 'is_visible' => 1]);
                    }
                } elseif ($f['type'] === 'image' && $store === 'column') {
                    ImageService::track($type, $id, $f['key'], $v ?: null);
                }
            }
            ImageService::track($type, $id, 'og_image', $state['seo']['og_media_id']);
        });

        if ($row['slug'] !== $p['slug'] && self::isLive($def, $row)) {
            DB::query('INSERT INTO redirects (from_path, to_url, code) VALUES (?, ?, 301) ON DUPLICATE KEY UPDATE to_url = VALUES(to_url), is_active = 1',
                ['/' . $def['public'] . $row['slug'], '/' . $def['public'] . $p['slug']]);
        }
        ActivityLog::log('update', $type, $id, 'Updated ' . strtolower($def['label']) . ' “' . $p[$def['title_key']] . '”');
    }

    /** Compare a validated state with the stored one using the stored shape (lines are strings there). */
    private static function normalise(array $state, array $before): array
    {
        $out = $state;
        foreach ($before['page'] as $k => $v) {
            if (!array_key_exists($k, $out['page'])) {
                $out['page'][$k] = $v;
            }
        }
        $out['page'] = array_intersect_key(array_replace($before['page'], $out['page']), $before['page']);
        return $out;
    }

    public static function saveSeo(int $seoId, array $seo): int
    {
        $row = [
            'meta_title' => $seo['meta_title'] ?: null, 'meta_description' => $seo['meta_description'] ?: null,
            'focus_keyword' => $seo['focus_keyword'] ?: null, 'canonical_url' => $seo['canonical_url'] ?: null,
            'og_title' => $seo['og_title'] ?: null, 'og_description' => $seo['og_description'] ?: null,
            'og_media_id' => $seo['og_media_id'], 'robots_index' => (int) $seo['robots_index'],
            'robots_follow' => (int) $seo['robots_follow'], 'schema_extra' => $seo['schema_extra'] !== '' ? $seo['schema_extra'] : null,
        ];
        if ($seoId && DB::value('SELECT id FROM seo_meta WHERE id = ?', [$seoId])) {
            DB::update('seo_meta', $row, 'id = ?', [$seoId]);
            return $seoId;
        }
        return DB::insert('seo_meta', $row);
    }

    /** Create a new draft with just a name. Returns the id. */
    public static function create(string $type, string $name): int
    {
        $def = self::def($type);
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'item';
        $slug = $base;
        for ($n = 2; DB::value("SELECT id FROM {$def['table']} WHERE slug = ?", [$slug]); $n++) {
            $slug = "$base-$n";
        }
        $order = (int) DB::value("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM {$def['table']}");
        $row = ['slug' => $slug, $def['title_key'] => $name, 'sort_order' => $order, 'created_by' => Auth::id(), 'updated_by' => Auth::id()];
        $row += $def['status'] === 'status' ? ['status' => 'draft'] : ['is_visible' => 0];
        if ($type === 'service') {
            $row['summary'] = '';
        }
        $row += $def['create'] ?? [];
        $id = DB::insert($def['table'], $row);
        ActivityLog::log('create', $type, $id, 'Created ' . strtolower($def['label']) . " “{$name}”");
        return $id;
    }

    public static function delete(string $type, int $id): void
    {
        $def = self::def($type);
        $row = self::find($type, $id);
        if (!$row) {
            return;
        }
        DB::transaction(static function () use ($def, $type, $id, $row): void {
            if ($type === 'university') {
                foreach (['university_levels', 'university_fields', 'university_gallery', 'university_programmes'] as $t) {
                    DB::query("DELETE FROM $t WHERE university_id = ?", [$id]);
                }
            } elseif ($type === 'level') {
                DB::query('DELETE FROM university_levels WHERE level_id = ?', [$id]);
                DB::query('UPDATE university_programmes SET level_id = NULL WHERE level_id = ?', [$id]);
            } elseif ($type === 'field') {
                DB::query('DELETE FROM university_fields WHERE field_id = ?', [$id]);
                DB::query('UPDATE university_programmes SET field_id = NULL WHERE field_id = ?', [$id]);
            } elseif ($type === 'post') {
                DB::query('DELETE FROM post_tags WHERE post_id = ?', [$id]);
                DB::query('UPDATE post_categories SET featured_post_id = NULL WHERE featured_post_id = ?', [$id]);
            } elseif ($type === 'post_category') {
                DB::query('UPDATE posts SET category_id = NULL WHERE category_id = ?', [$id]);
            } elseif ($type === 'author') {
                DB::query('UPDATE posts SET author_id = NULL WHERE author_id = ?', [$id]);
            } elseif ($type === 'tag') {
                DB::query('DELETE FROM post_tags WHERE tag_id = ?', [$id]);
            }
            if ($def['faq_scope']) {
                DB::query('DELETE FROM faqs WHERE scope_type = ? AND scope_id = ?', [$def['faq_scope'], $id]);
            }
            DB::query('DELETE FROM media_usage WHERE entity_type = ? AND entity_id = ?', [$type, $id]);
            DB::query('DELETE FROM revisions WHERE entity_type = ? AND entity_id = ?', [$type, $id]);
            DB::query("DELETE FROM {$def['table']} WHERE id = ?", [$id]);
            if ($row['seo_id']) {
                DB::query('DELETE FROM seo_meta WHERE id = ?', [(int) $row['seo_id']]);
            }
        });
        ActivityLog::log('delete', $type, $id, 'Deleted ' . strtolower($def['label']) . ' “' . $row['name'] . '”');
    }

    // ------------------------------------------------------------------ revisions

    public static function revision(string $type, int $id, array $state, string $note): void
    {
        $user = Auth::user();
        DB::insert('revisions', [
            'entity_type' => $type, 'entity_id' => $id, 'admin_id' => Auth::id(),
            'snapshot' => json_encode(['note' => $note, 'by' => $user['name'] ?? null, 'state' => $state], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $keep = DB::value('SELECT id FROM revisions WHERE entity_type = ? AND entity_id = ? ORDER BY id DESC LIMIT 1 OFFSET ' . (self::MAX_REVISIONS - 1), [$type, $id]);
        if ($keep) {
            DB::query('DELETE FROM revisions WHERE entity_type = ? AND entity_id = ? AND id < ?', [$type, $id, (int) $keep]);
        }
    }

    public static function revisions(string $type, int $id): array
    {
        $def = self::def($type);
        $rows = DB::all('SELECT r.id, r.created_at, r.snapshot, a.name AS admin FROM revisions r LEFT JOIN admins a ON a.id = r.admin_id
                          WHERE r.entity_type = ? AND r.entity_id = ? ORDER BY r.id DESC', [$type, $id]);
        return array_map(static function ($r) use ($def) {
            $snap = json_decode((string) $r['snapshot'], true) ?: [];
            $st = $snap['state'] ?? [];
            return [
                'id' => (int) $r['id'], 'at' => $r['created_at'], 'by' => $r['admin'] ?? ($snap['by'] ?? 'Unknown'),
                'note' => $snap['note'] ?? 'Saved', 'title' => $st['page'][$def['title_key']] ?? '',
                'sections' => null, 'status' => in_array($st['page']['status'] ?? '', ['published', 'scheduled'], true) ? 'live' : 'hidden',
            ];
        }, $rows);
    }

    public static function revisionCount(string $type, int $id): int
    {
        return (int) DB::value('SELECT COUNT(*) FROM revisions WHERE entity_type = ? AND entity_id = ?', [$type, $id]);
    }

    public static function revisionState(string $type, int $id, int $revId): ?array
    {
        $snap = DB::value('SELECT snapshot FROM revisions WHERE id = ? AND entity_type = ? AND entity_id = ?', [$revId, $type, $id]);
        $data = $snap ? json_decode((string) $snap, true) : null;
        return $data['state'] ?? null;
    }

    // ------------------------------------------------------------------ previews

    public static function storePreview(string $type, int $id, array $state): string
    {
        $token = bin2hex(random_bytes(12));
        $all = (array) Session::get('entity_previews', []);
        $all[$token] = ['type' => $type, 'id' => $id, 'state' => $state, 'at' => time()];
        uasort($all, static fn ($a, $b) => $b['at'] <=> $a['at']);
        Session::set('entity_previews', array_slice($all, 0, 5, true));
        return $token;
    }

    /** A signed-in admin's preview of unsaved changes, or null. */
    public static function preview(string $type, string $token): ?array
    {
        if ($token === '' || !Auth::check() || !preg_match('/^[a-f0-9]{24}$/', $token)) {
            return null;
        }
        $p = ((array) Session::get('entity_previews', []))[$token] ?? null;
        return $p && $p['type'] === $type && $p['at'] > time() - 7200 ? $p : null;
    }

    // ------------------------------------------------------------------ admin helpers

    /** Share of recommended university fields that are filled (list "completeness" bar). */
    public static function completeness(array $u, int $levels, int $programmes, int $gallery): int
    {
        $checks = [
            $u['city'] ?? '', $u['card_excerpt'] ?? '', $u['overview'] ?? '', $u['cover_media_id'] ?? '', $u['logo_media_id'] ?? '',
            $u['official_url'] ?? '', $u['institution_type'] ?? '', $u['intakes'] && $u['intakes'] !== '[]' ? 1 : '',
            $u['entry_requirements'] ?? '', $u['address'] ?? '', $levels ?: '', $programmes ?: '', $gallery ?: '',
            $u['campus_life'] ?? '', $u['facilities'] && $u['facilities'] !== '[]' ? 1 : '',
        ];
        $filled = count(array_filter($checks, static fn ($v) => $v !== '' && $v !== null && trim(strip_tags((string) $v)) !== '' && !str_starts_with((string) $v, '[DUMMY]')));
        return (int) round($filled / count($checks) * 100);
    }
}
