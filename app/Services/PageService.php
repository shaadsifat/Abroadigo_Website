<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;

/**
 * Pages with sections (PLAN 9, 10.4, 10.11): load/save a whole page state
 * (page + SEO + sections), revisions, preview drafts and public lookup.
 *
 * State shape (same in the editor JS, revisions and previews):
 *   ['page' => [...], 'seo' => [...], 'sections' => [['id','type','anchor','visible','background','data'], …]]
 */
final class PageService
{
    public const MAX_REVISIONS = 30;
    public const RESERVED = ['admin', 'media', 'assets', 'install', 'storage', 'style-guide', 'universities', 'study-levels', 'fields-of-study',
        'services', 'notices', 'blog', 'faq', 'search', 'sitemap', 'sitemap-xml', 'feed', 'robots-txt', 'api', 'compare', 'events', 'process'];
    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published'];
    private const SEO_KEYS = ['meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'og_title', 'og_description', 'og_media_id', 'robots_index', 'robots_follow', 'schema_extra'];

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM pages WHERE id = ?', [$id]);
    }

    public static function url(array $page): string
    {
        return '/' . $page['slug'];
    }

    /** The editable state of a page. */
    public static function state(int $id): ?array
    {
        $p = self::find($id);
        if (!$p) {
            return null;
        }
        $seo = $p['seo_id'] ? DB::one('SELECT * FROM seo_meta WHERE id = ?', [(int) $p['seo_id']]) : null;
        $sections = [];
        foreach (DB::all('SELECT * FROM page_sections WHERE page_id = ? ORDER BY sort_order, id', [$id]) as $s) {
            $sections[] = [
                'id' => (int) $s['id'], 'type' => $s['section_type'], 'anchor' => (string) $s['anchor'],
                'visible' => (bool) $s['is_visible'], 'background' => $s['background'],
                'data' => array_replace(Sections::defaults($s['section_type']), (array) json_decode((string) $s['data'], true)),
            ];
        }
        return [
            'page' => [
                'title' => $p['title'], 'slug' => $p['slug'], 'status' => $p['status'], 'template' => $p['template'],
                'hero_media_id' => $p['hero_media_id'] ? (int) $p['hero_media_id'] : null,
            ],
            'seo' => self::seoArray($seo),
            'sections' => $sections,
        ];
    }

    public static function seoArray(?array $row): array
    {
        $out = [];
        foreach (self::SEO_KEYS as $k) {
            $out[$k] = $row[$k] ?? null;
        }
        $out['robots_index'] = $row ? (bool) $row['robots_index'] : true;
        $out['robots_follow'] = $row ? (bool) $row['robots_follow'] : true;
        $out['og_media_id'] = !empty($row['og_media_id']) ? (int) $row['og_media_id'] : null;
        foreach (['meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'og_title', 'og_description'] as $k) {
            $out[$k] = (string) ($out[$k] ?? '');
        }
        $out['schema_extra'] = $row && $row['schema_extra'] !== null ? (string) $row['schema_extra'] : '';
        return $out;
    }

    // ------------------------------------------------------------------ validation

    /**
     * Validate and normalise a posted state.
     * @return array{0: array, 1: array<string,string>, 2: array<string,string>} [state, errors, warnings]
     */
    public static function validate(array $page, array $in): array
    {
        $rules = Sections::rules();
        $errors = [];
        $warnings = [];
        $p = (array) ($in['page'] ?? []);
        $system = (bool) $page['is_system'];

        $title = trim(preg_replace('/\s+/u', ' ', (string) ($p['title'] ?? '')) ?? '');
        if ($title === '') {
            $errors['page.title'] = 'Give the page a name.';
        } elseif (mb_strlen($title) > 120) {
            $errors['page.title'] = 'Keep the page name under 120 characters.';
        }

        $slug = $system ? $page['slug'] : strtolower(trim((string) ($p['slug'] ?? '')));
        if (!$system) {
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 160) {
                $errors['page.slug'] = 'Use lowercase letters, numbers and single hyphens only, e.g. “scholarships”.';
            } elseif (in_array($slug, self::RESERVED, true)) {
                $errors['page.slug'] = 'This address is used by another part of the website. Choose another.';
            } elseif (DB::value('SELECT id FROM pages WHERE slug = ? AND id <> ?', [$slug, (int) $page['id']])) {
                $errors['page.slug'] = 'Another page already uses this address.';
            }
        }

        $template = $system ? $page['template'] : (string) ($p['template'] ?? 'generic-sections');
        if (!isset(Sections::templates()[$template])) {
            $template = 'generic-sections';
        }
        $status = isset(self::STATUSES[$p['status'] ?? '']) ? $p['status'] : 'draft';
        if ($page['slug'] === '' && $status !== 'published') {
            $status = 'published'; // the home page can never be a draft
            $warnings['page.status'] = 'The home page is always published.';
        }

        $hero = is_numeric($p['hero_media_id'] ?? null) ? (int) $p['hero_media_id'] : null;
        if ($hero && !DB::value('SELECT id FROM media WHERE id = ?', [$hero])) {
            $hero = null;
        }

        // SEO panel (PLAN 10.11) — only hard limits block saving.
        $s = (array) ($in['seo'] ?? []);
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
            $schema = (string) DB::value('SELECT schema_extra FROM seo_meta WHERE id = ?', [(int) $page['seo_id']]);
        } elseif ($schema !== '') {
            json_decode($schema);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors['seo.schema_extra'] = 'This is not valid JSON: ' . json_last_error_msg() . '.';
            }
        }
        $seo['schema_extra'] = $schema;

        // Sections
        $allowed = Sections::allowed($template);
        $sections = [];
        foreach (array_values((array) ($in['sections'] ?? [])) as $i => $sec) {
            $type = (string) ($sec['type'] ?? '');
            if (!in_array($type, $allowed, true)) {
                $errors["sections.$i"] = 'This section type is not allowed on a ' . (Sections::templates()[$template]['label'] ?? 'this') . ' page.';
                continue;
            }
            [$data, $errs, $warns] = Sections::clean($type, $sec['data'] ?? []);
            foreach ($errs as $k => $m) {
                $errors["sections.$i.$k"] = $m;
            }
            foreach ($warns as $k => $m) {
                $warnings["sections.$i.$k"] = $m;
            }
            $anchor = strtolower(trim((string) ($sec['anchor'] ?? '')));
            if ($anchor !== '' && !preg_match('/^[a-z][a-z0-9\-]{1,59}$/', $anchor)) {
                $errors["sections.$i.anchor"] = 'Anchors use lowercase letters, numbers and hyphens, starting with a letter.';
            }
            $sections[] = [
                'id' => is_numeric($sec['id'] ?? null) ? (int) $sec['id'] : null,
                'type' => $type, 'anchor' => $anchor,
                'visible' => filter_var($sec['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'background' => isset(Sections::BACKGROUNDS[$sec['background'] ?? '']) ? $sec['background'] : 'white',
                'data' => $data,
            ];
        }

        $state = [
            'page' => ['title' => $title, 'slug' => $slug, 'status' => $status, 'template' => $template, 'hero_media_id' => $hero],
            'seo' => $seo,
            'sections' => $sections,
        ];
        return [$state, $errors, $warnings];
    }

    // ------------------------------------------------------------------ saving

    /** Save a validated state. Returns the new section ids in order. */
    public static function save(int $id, array $state, string $note = 'Saved'): array
    {
        $page = self::find($id);
        $before = self::state($id);
        $ids = DB::transaction(static function () use ($id, $page, $state, $before, $note): array {
            if ($before && self::differs($before, $state)) {
                self::revision($id, $before, $note);
            }
            // SEO row
            $seo = $state['seo'];
            $seoRow = [
                'meta_title' => $seo['meta_title'] ?: null, 'meta_description' => $seo['meta_description'] ?: null,
                'focus_keyword' => $seo['focus_keyword'] ?: null, 'canonical_url' => $seo['canonical_url'] ?: null,
                'og_title' => $seo['og_title'] ?: null, 'og_description' => $seo['og_description'] ?: null,
                'og_media_id' => $seo['og_media_id'], 'robots_index' => (int) $seo['robots_index'],
                'robots_follow' => (int) $seo['robots_follow'], 'schema_extra' => $seo['schema_extra'] !== '' ? $seo['schema_extra'] : null,
            ];
            $seoId = (int) $page['seo_id'];
            if ($seoId && DB::value('SELECT id FROM seo_meta WHERE id = ?', [$seoId])) {
                DB::update('seo_meta', $seoRow, 'id = ?', [$seoId]);
            } else {
                $seoId = DB::insert('seo_meta', $seoRow);
            }

            $p = $state['page'];
            $published = $p['status'] === 'published' && !$page['published_at'] ? date('Y-m-d H:i:s') : $page['published_at'];
            DB::update('pages', [
                'title' => $p['title'], 'slug' => $p['slug'], 'status' => $p['status'], 'template' => $p['template'],
                'hero_media_id' => $p['hero_media_id'], 'seo_id' => $seoId, 'published_at' => $published,
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$id]);

            // Sections: update kept rows, insert new, delete removed.
            $existing = array_map('intval', array_column(DB::all('SELECT id FROM page_sections WHERE page_id = ?', [$id]), 'id'));
            $kept = [];
            $out = [];
            foreach ($state['sections'] as $order => $s) {
                $row = [
                    'section_type' => $s['type'], 'anchor' => $s['anchor'] ?: null, 'sort_order' => $order,
                    'is_visible' => (int) $s['visible'], 'background' => $s['background'],
                    'data' => json_encode($s['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
                if ($s['id'] && in_array($s['id'], $existing, true) && !in_array($s['id'], $kept, true)) {
                    DB::update('page_sections', $row, 'id = ? AND page_id = ?', [$s['id'], $id]);
                    $sid = $s['id'];
                } else {
                    $sid = DB::insert('page_sections', $row + ['page_id' => $id]);
                }
                $kept[] = $sid;
                $out[] = $sid;
            }
            $gone = array_diff($existing, $kept);
            if ($gone) {
                $in = implode(',', array_map('intval', $gone));
                DB::query("DELETE FROM page_sections WHERE id IN ($in)");
                DB::query("DELETE FROM media_usage WHERE entity_type = 'section' AND entity_id IN ($in)");
            }

            // Media usage ("Used on" + delete protection)
            foreach ($state['sections'] as $i => $s) {
                DB::query("DELETE FROM media_usage WHERE entity_type = 'section' AND entity_id = ?", [$out[$i]]);
                foreach (Sections::media($s['type'], $s['data']) as $key => $mid) {
                    ImageService::track('section', $out[$i], $key, $mid);
                }
            }
            ImageService::track('page', $id, 'hero', $p['hero_media_id']);
            ImageService::track('page', $id, 'og_image', $state['seo']['og_media_id']);
            return $out;
        });

        if ($page['slug'] !== $state['page']['slug'] && $page['status'] === 'published') {
            // Keep old links working (PLAN 16: slug changes create a 301).
            DB::query('INSERT INTO redirects (from_path, to_url, code) VALUES (?, ?, 301) ON DUPLICATE KEY UPDATE to_url = VALUES(to_url), is_active = 1',
                ['/' . $page['slug'], '/' . $state['page']['slug']]);
        }
        ActivityLog::log('update', 'page', $id, 'Updated page “' . $state['page']['title'] . '”');
        return $ids;
    }

    private static function differs(array $a, array $b): bool
    {
        $norm = static function (array $s): string {
            foreach ($s['sections'] as &$sec) {
                unset($sec['id']);
            }
            return json_encode($s);
        };
        return $norm($a) !== $norm($b);
    }

    // ------------------------------------------------------------------ revisions

    public static function revision(int $pageId, array $state, string $note): void
    {
        $user = Auth::user();
        DB::insert('revisions', [
            'entity_type' => 'page', 'entity_id' => $pageId, 'admin_id' => Auth::id(),
            'snapshot' => json_encode(['note' => $note, 'by' => $user['name'] ?? null, 'state' => $state], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $keep = DB::value("SELECT id FROM revisions WHERE entity_type = 'page' AND entity_id = ? ORDER BY id DESC LIMIT 1 OFFSET " . (self::MAX_REVISIONS - 1), [$pageId]);
        if ($keep) {
            DB::query("DELETE FROM revisions WHERE entity_type = 'page' AND entity_id = ? AND id < ?", [$pageId, (int) $keep]);
        }
    }

    public static function revisions(int $pageId): array
    {
        $rows = DB::all("SELECT r.id, r.created_at, r.snapshot, a.name AS admin FROM revisions r LEFT JOIN admins a ON a.id = r.admin_id
                          WHERE r.entity_type = 'page' AND r.entity_id = ? ORDER BY r.id DESC", [$pageId]);
        return array_map(static function ($r) {
            $snap = json_decode((string) $r['snapshot'], true) ?: [];
            $st = $snap['state'] ?? [];
            return [
                'id' => (int) $r['id'], 'at' => $r['created_at'], 'by' => $r['admin'] ?? ($snap['by'] ?? 'Unknown'),
                'note' => $snap['note'] ?? 'Saved', 'title' => $st['page']['title'] ?? '',
                'sections' => count($st['sections'] ?? []), 'status' => $st['page']['status'] ?? '',
            ];
        }, $rows);
    }

    public static function revisionState(int $pageId, int $revId): ?array
    {
        $snap = DB::value("SELECT snapshot FROM revisions WHERE id = ? AND entity_type = 'page' AND entity_id = ?", [$revId, $pageId]);
        $data = $snap ? json_decode((string) $snap, true) : null;
        return $data['state'] ?? null;
    }

    // ------------------------------------------------------------------ previews (PLAN 10.1 "Live preview")

    public static function storePreview(int $pageId, array $state): string
    {
        $token = bin2hex(random_bytes(12));
        $all = (array) Session::get('page_previews', []);
        $all[$token] = ['page_id' => $pageId, 'state' => $state, 'at' => time()];
        uasort($all, static fn ($a, $b) => $b['at'] <=> $a['at']);
        Session::set('page_previews', array_slice($all, 0, 5, true));
        return $token;
    }

    public static function preview(string $token): ?array
    {
        if (!Auth::check() || !preg_match('/^[a-f0-9]{24}$/', $token)) {
            return null;
        }
        $p = ((array) Session::get('page_previews', []))[$token] ?? null;
        return $p && $p['at'] > time() - 7200 ? $p : null;
    }

    // ------------------------------------------------------------------ public

    public static function published(string $slug): ?array
    {
        return DB::one("SELECT * FROM pages WHERE slug = ? AND status = 'published'", [$slug]);
    }

    public static function publicSections(int $pageId): array
    {
        return array_map(static fn ($s) => [
            'type' => $s['section_type'], 'anchor' => (string) $s['anchor'], 'visible' => true, 'background' => $s['background'],
            'data' => (array) json_decode((string) $s['data'], true),
        ], DB::all('SELECT * FROM page_sections WHERE page_id = ? AND is_visible = 1 ORDER BY sort_order, id', [$pageId]));
    }
}
