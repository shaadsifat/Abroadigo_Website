<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\ActivityLog;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\EntityService;

/** Universities list, featured order and programmes CSV (PLAN 10.5). Editing is shared in EntityController. */
final class UniversitiesController extends EntityController
{
    protected string $type = 'university';

    public function index(Request $request): Response
    {
        $rows = DB::all('SELECT u.*,
                (SELECT COUNT(*) FROM university_levels l WHERE l.university_id = u.id) AS n_levels,
                (SELECT COUNT(*) FROM university_programmes p WHERE p.university_id = u.id) AS n_programmes,
                (SELECT COUNT(*) FROM university_gallery g WHERE g.university_id = u.id) AS n_gallery
              FROM universities u ORDER BY u.sort_order, u.name');
        $levels = [];
        foreach (DB::all('SELECT ul.university_id, l.name FROM university_levels ul JOIN programme_levels l ON l.id = ul.level_id ORDER BY l.sort_order') as $r) {
            $levels[(int) $r['university_id']][] = $r['name'];
        }
        foreach ($rows as &$r) {
            $r['level_names'] = $levels[(int) $r['id']] ?? [];
            $r['complete'] = EntityService::completeness($r, (int) $r['n_levels'], (int) $r['n_programmes'], (int) $r['n_gallery']);
        }
        return $this->admin('universities', ['rows' => $rows, 'def' => $this->def()]);
    }

    /** Star on the list: featured on / off. */
    public function feature(Request $request, string $id): Response
    {
        $u = DB::one('SELECT id, name, is_featured FROM universities WHERE id = ?', [(int) $id]);
        if (!$u) {
            return Response::json(['error' => 'Not found.'], 404);
        }
        $on = !$u['is_featured'];
        DB::update('universities', ['is_featured' => (int) $on, 'featured_order' => $on ? (int) DB::value('SELECT COALESCE(MAX(featured_order), 0) + 1 FROM universities WHERE is_featured = 1') : 0], 'id = ?', [(int) $id]);
        ActivityLog::log('update', 'university', (int) $id, ($on ? 'Featured ' : 'Unfeatured ') . "“{$u['name']}”");
        return Response::json(['ok' => true, 'featured' => $on, 'count' => (int) DB::value('SELECT COUNT(*) FROM universities WHERE is_featured = 1')]);
    }

    /** Photos & logos: every university's logo and card photo on one screen; each change saves at once. */
    public function media(Request $request): Response
    {
        $rows = DB::all('SELECT id, slug, name, short_name, city, country, status, logo_media_id, card_media_id, cover_media_id FROM universities ORDER BY sort_order, name');
        return $this->admin('universities-media', ['rows' => $rows]);
    }

    public function mediaSave(Request $request, string $id): Response
    {
        $u = DB::one('SELECT id, name FROM universities WHERE id = ?', [(int) $id]);
        $col = ['logo' => 'logo_media_id', 'card' => 'card_media_id'][$request->str('field')] ?? null;
        if (!$u || !$col) {
            return Response::json(['error' => 'Not found.'], 404);
        }
        $mid = (int) $request->str('media_id') ?: null;
        if ($mid && !DB::value('SELECT id FROM media WHERE id = ?', [$mid])) {
            return Response::json(['error' => 'That image no longer exists. Choose it again.'], 422);
        }
        DB::update('universities', [$col => $mid, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $id]);
        \App\Services\ImageService::track('university', (int) $id, $col, $mid);
        $what = $col === 'logo_media_id' ? 'logo' : 'card photo';
        ActivityLog::log('update', 'university', (int) $id, ($mid ? 'Set the ' : 'Removed the ') . $what . " of “{$u['name']}”");
        $done = DB::one('SELECT SUM(logo_media_id IS NOT NULL) AS logos, SUM(card_media_id IS NOT NULL OR cover_media_id IS NOT NULL) AS photos, COUNT(*) AS n FROM universities');
        return Response::json(['ok' => true, 'logos' => (int) $done['logos'], 'photos' => (int) $done['photos'], 'n' => (int) $done['n']]);
    }

    public function featured(Request $request): Response
    {
        $rows = DB::all('SELECT id, slug, name, short_name, city, logo_media_id, status FROM universities WHERE is_featured = 1 ORDER BY featured_order, name');
        $others = DB::all('SELECT id, name FROM universities WHERE is_featured = 0 ORDER BY name');
        $sec = DB::one("SELECT data FROM page_sections WHERE page_id = (SELECT id FROM pages WHERE slug = '') AND section_type = 'universities_featured' LIMIT 1");
        $count = (int) (json_decode((string) ($sec['data'] ?? ''), true)['count'] ?? 6);
        return $this->admin('universities-featured', ['rows' => $rows, 'others' => $others, 'homeCount' => $count]);
    }

    public function featuredSave(Request $request): Response
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', $request->str('ids')))));
        DB::transaction(static function () use ($ids): void {
            DB::query('UPDATE universities SET is_featured = 0, featured_order = 0');
            foreach ($ids as $i => $id) {
                DB::update('universities', ['is_featured' => 1, 'featured_order' => $i + 1], 'id = ?', [$id]);
            }
        });
        ActivityLog::log('update', 'university', null, 'Changed the featured universities (' . count($ids) . ')');
        return Response::json(['ok' => true]);
    }

    /** Programmes as CSV: name,level,field,duration,note (PLAN 10.5 "export"). */
    public function programmesCsv(Request $request, string $id): Response
    {
        $u = DB::one('SELECT slug FROM universities WHERE id = ?', [(int) $id]);
        if (!$u) {
            return Response::json(['error' => 'Not found.'], 404);
        }
        $rows = DB::all('SELECT p.name, l.name AS level, f.name AS field, p.duration, p.note FROM university_programmes p
                           LEFT JOIN programme_levels l ON l.id = p.level_id LEFT JOIN study_fields f ON f.id = p.field_id
                          WHERE p.university_id = ? ORDER BY p.sort_order, p.id', [(int) $id]);
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['name', 'level', 'field', 'duration', 'note'], ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($fh, array_map(static fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : (string) $v, array_values($r)), ',', '"', '');
        }
        rewind($fh);
        $csv = "\xEF\xBB\xBF" . stream_get_contents($fh);
        return (new Response($csv, 200))
            ->header('Content-Type', 'text/csv; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="' . $u['slug'] . '-programmes.csv"');
    }
}
