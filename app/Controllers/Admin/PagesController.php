<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\DB;
use App\Core\ErrorPages;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\PageService;
use App\Services\Sections;
use App\Services\SiteData;

/** Pages list + page editor with the section builder, SEO panel, revisions and previews (PLAN 10.4, 10.11). */
final class PagesController extends Controller
{
    public function index(Request $request): Response
    {
        $pages = DB::all('SELECT p.*, (SELECT COUNT(*) FROM page_sections s WHERE s.page_id = p.id) AS sections,
                                 (SELECT COUNT(*) FROM page_sections s WHERE s.page_id = p.id AND s.is_visible = 1) AS visible
                            FROM pages p ORDER BY p.is_system DESC, p.slug = \'\' DESC, p.title');
        return $this->admin('pages', ['pages' => $pages, 'templates' => Sections::templates()]);
    }

    public function create(Request $request): Response
    {
        $title = trim(preg_replace('/\s+/u', ' ', $request->str('title')) ?? '');
        $slug = strtolower(trim($request->str('slug')));
        if ($slug === '') {
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
        }
        $error = match (true) {
            $title === '' || mb_strlen($title) > 120 => 'Give the page a name (up to 120 characters).',
            !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) => 'Use lowercase letters, numbers and hyphens for the address.',
            in_array($slug, PageService::RESERVED, true) => 'That address is used by another part of the website.',
            (bool) DB::value('SELECT id FROM pages WHERE slug = ?', [$slug]) => 'Another page already uses /' . $slug . '.',
            default => null,
        };
        if ($error) {
            return $this->back(admin_url('pages'), 'error', $error);
        }
        $id = DB::insert('pages', ['slug' => $slug, 'template' => 'generic-sections', 'title' => $title, 'status' => 'draft', 'is_system' => 0]);
        DB::insert('page_sections', ['page_id' => $id, 'section_type' => 'page_header', 'sort_order' => 0,
            'data' => json_encode(array_replace(Sections::defaults('page_header'), ['title' => $title]), JSON_UNESCAPED_UNICODE)]);
        ActivityLog::log('create', 'page', $id, "Created page “{$title}”");
        return $this->back(admin_url("pages/$id"), 'success', 'Page created as a draft. Add sections, then publish.');
    }

    public function edit(Request $request, string $id): Response
    {
        $page = PageService::find((int) $id);
        if (!$page) {
            return ErrorPages::notFound($request);
        }
        $state = PageService::state((int) $id);
        $editor = DB::one("SELECT a.name, l.created_at FROM activity_log l LEFT JOIN admins a ON a.id = l.admin_id
                            WHERE l.entity_type = 'page' AND l.entity_id = ? ORDER BY l.id DESC LIMIT 1", [(int) $id]);
        return $this->admin('page-edit', [
            'page' => $page, 'state' => $state, 'lastEdit' => $editor,
            'types' => Sections::types(), 'allowed' => Sections::allowed($state['page']['template']),
            'templates' => Sections::templates(), 'links' => $this->linkTargets(),
            'revisionCount' => (int) DB::value("SELECT COUNT(*) FROM revisions WHERE entity_type = 'page' AND entity_id = ?", [(int) $id]),
            'minWords' => Sections::config()['min_words'],
        ]);
    }

    public function save(Request $request, string $id): Response
    {
        $page = PageService::find((int) $id);
        if (!$page) {
            return Response::json(['error' => 'This page no longer exists.'], 404);
        }
        $in = json_decode($request->str('state'), true);
        if (!is_array($in)) {
            return Response::json(['error' => 'The editor sent an unreadable request. Reload the page and try again.'], 400);
        }
        [$state, $errors, $warnings] = PageService::validate($page, $in);
        if ($errors) {
            return Response::json(['error' => 'Please fix the highlighted fields.', 'errors' => $errors, 'warnings' => $warnings], 422);
        }
        $ids = PageService::save((int) $id, $state, $request->str('note') ?: 'Saved');
        $fresh = PageService::find((int) $id);
        return Response::json([
            'ok' => true, 'ids' => $ids, 'warnings' => $warnings, 'updated_at' => $fresh['updated_at'],
            'url' => PageService::url($fresh), 'status' => $fresh['status'],
            'revisions' => (int) DB::value("SELECT COUNT(*) FROM revisions WHERE entity_type = 'page' AND entity_id = ?", [(int) $id]),
        ]);
    }

    public function preview(Request $request, string $id): Response
    {
        $page = PageService::find((int) $id);
        $in = json_decode($request->str('state'), true);
        if (!$page || !is_array($in)) {
            return Response::json(['error' => 'Preview failed. Reload the page and try again.'], 400);
        }
        [$state, $errors] = PageService::validate($page, $in);
        if ($errors) {
            return Response::json(['error' => 'Fix the highlighted fields to preview.', 'errors' => $errors], 422);
        }
        $token = PageService::storePreview((int) $id, $state);
        return Response::json(['url' => '/' . $page['slug'] . '?preview=' . $token]);
    }

    /** Render editor cards for a list of sections (new section, autosave restore). */
    public function cards(Request $request, string $id): Response
    {
        $page = PageService::find((int) $id);
        $list = json_decode($request->str('sections'), true);
        if (!$page || !is_array($list)) {
            return Response::json(['error' => 'Bad request.'], 400);
        }
        $allowed = Sections::allowed($page['template']);
        $html = '';
        foreach ($list as $s) {
            $type = (string) ($s['type'] ?? '');
            if (!in_array($type, $allowed, true)) {
                continue;
            }
            $html .= View::render('admin/partials/section-card', ['s' => [
                'id' => $s['id'] ?? null, 'type' => $type, 'anchor' => (string) ($s['anchor'] ?? ''),
                'visible' => $s['visible'] ?? true, 'background' => $s['background'] ?? 'white',
                'data' => is_array($s['data'] ?? null) ? $s['data'] : Sections::defaults($type),
            ], 'open' => !empty($s['open'])]);
        }
        return Response::json(['html' => $html]);
    }

    public function revisions(Request $request, string $id): Response
    {
        return Response::json(['items' => PageService::revisions((int) $id)]);
    }

    public function restore(Request $request, string $id, string $rev): Response
    {
        $page = PageService::find((int) $id);
        $state = PageService::revisionState((int) $id, (int) $rev);
        if (!$page || !$state) {
            return Response::json(['error' => 'That version no longer exists.'], 404);
        }
        [$clean, $errors] = PageService::validate($page, $state);
        if ($errors) {
            // e.g. an image used in the old version was deleted since — restore what we can.
            foreach ($clean['sections'] as &$s) {
                $s['data'] = Sections::clean($s['type'], $s['data'])[0];
            }
        }
        PageService::save((int) $id, $clean, 'Before restoring an older version');
        ActivityLog::log('restore', 'page', (int) $id, 'Restored a page version from revision #' . (int) $rev);
        return Response::json(['ok' => true]);
    }

    public function duplicate(Request $request, string $id): Response
    {
        $page = PageService::find((int) $id);
        if (!$page || $page['slug'] === '') {
            return $this->back(admin_url('pages'), 'error', 'This page cannot be duplicated.');
        }
        $base = ($page['slug'] ?: 'page') . '-copy';
        $slug = $base;
        for ($n = 2; DB::value('SELECT id FROM pages WHERE slug = ?', [$slug]); $n++) {
            $slug = "$base-$n";
        }
        $template = $page['is_system'] ? 'generic-sections' : $page['template'];
        $new = DB::insert('pages', ['slug' => $slug, 'template' => $template, 'title' => $page['title'] . ' (copy)', 'status' => 'draft', 'is_system' => 0]);
        $allowed = Sections::allowed($template);
        foreach (DB::all('SELECT * FROM page_sections WHERE page_id = ? ORDER BY sort_order', [(int) $id]) as $s) {
            if (in_array($s['section_type'], $allowed, true)) {
                DB::insert('page_sections', ['page_id' => $new, 'section_type' => $s['section_type'], 'anchor' => $s['anchor'], 'sort_order' => $s['sort_order'],
                    'is_visible' => $s['is_visible'], 'background' => $s['background'], 'data' => $s['data']]);
            }
        }
        ActivityLog::log('create', 'page', $new, "Duplicated “{$page['title']}”");
        return $this->back(admin_url("pages/$new"), 'success', 'Copy created as a draft.');
    }

    public function delete(Request $request, string $id): Response
    {
        $page = PageService::find((int) $id);
        if (!$page || $page['is_system']) {
            return $this->back(admin_url('pages'), 'error', 'System pages cannot be deleted. You can hide their sections instead.');
        }
        $sids = array_column(DB::all('SELECT id FROM page_sections WHERE page_id = ?', [(int) $id]), 'id');
        DB::transaction(static function () use ($id, $page, $sids): void {
            if ($sids) {
                DB::query('DELETE FROM media_usage WHERE entity_type = \'section\' AND entity_id IN (' . implode(',', array_map('intval', $sids)) . ')');
            }
            DB::query("DELETE FROM media_usage WHERE entity_type = 'page' AND entity_id = ?", [(int) $id]);
            DB::query("DELETE FROM revisions WHERE entity_type = 'page' AND entity_id = ?", [(int) $id]);
            DB::query('DELETE FROM pages WHERE id = ?', [(int) $id]);
            if ($page['seo_id']) {
                DB::query('DELETE FROM seo_meta WHERE id = ?', [(int) $page['seo_id']]);
            }
        });
        ActivityLog::log('delete', 'page', (int) $id, "Deleted page “{$page['title']}”");
        return $this->back(admin_url('pages'), 'success', "“{$page['title']}” was deleted.");
    }

    /** Internal link targets for the link picker, grouped. */
    private function linkTargets(): array
    {
        $groups = ['Pages' => []];
        foreach (DB::all('SELECT id, slug, title FROM pages ORDER BY slug = \'\' DESC, title') as $p) {
            $groups['Pages']['page:' . $p['id']] = $p['title'] . '  (/' . $p['slug'] . ')';
        }
        foreach (SiteData::universities() as $u) {
            $groups['Universities']['path:/universities/' . $u['slug']] = $u['name'];
        }
        foreach (SiteData::levels() as $l) {
            $groups['Study levels']['path:/study-levels/' . $l['slug']] = $l['name'] ?? $l['title'] ?? $l['slug'];
        }
        foreach (SiteData::fields() as $f) {
            $groups['Fields of study']['path:/fields-of-study/' . $f['slug']] = $f['name'] ?? $f['title'] ?? $f['slug'];
        }
        foreach (SiteData::services() as $s) {
            $groups['Services']['path:/services/' . $s['slug']] = $s['title'] ?? $s['slug'];
        }
        return $groups;
    }
}
