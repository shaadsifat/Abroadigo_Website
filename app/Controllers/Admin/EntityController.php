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
use App\Services\EntityService;
use App\Services\Sections;

/**
 * Shared editor actions for universities, study levels and fields of study (PLAN 10.5):
 * create, edit (tabs + SEO), save, preview, revisions, restore, delete, list ordering.
 */
abstract class EntityController extends Controller
{
    protected string $type = '';

    protected function def(): array
    {
        return EntityService::def($this->type);
    }

    public function create(Request $request): Response
    {
        $def = $this->def();
        $name = trim(preg_replace('/\s+/u', ' ', $request->str('name')) ?? '');
        $max = match ($this->type) { 'university', 'notice' => 100, 'post' => 90, 'author' => 60, default => 40 };
        if ($name === '' || mb_strlen($name) > $max) {
            return $this->back(admin_url($def['admin']), 'error', 'Type a name to create the ' . strtolower($def['label']) . '.');
        }
        $id = EntityService::create($this->type, $name);
        return $this->back(admin_url($def['admin'] . '/' . $id), 'success', "“{$name}” was created as " . ($def['status'] === 'status' ? 'a draft' : 'a hidden draft') . '. Fill it in, then ' . ($def['status'] === 'status' ? 'publish.' : 'make it visible.'));
    }

    public function edit(Request $request, string $id): Response
    {
        $def = $this->def();
        $row = EntityService::find($this->type, (int) $id);
        if (!$row) {
            return ErrorPages::notFound($request);
        }
        $last = DB::one('SELECT a.name, l.created_at FROM activity_log l LEFT JOIN admins a ON a.id = l.admin_id
                          WHERE l.entity_type = ? AND l.entity_id = ? ORDER BY l.id DESC LIMIT 1', [$this->type, (int) $id]);
        return $this->admin('entity-edit', [
            'def' => $def, 'row' => $row, 'state' => EntityService::state($this->type, (int) $id), 'lastEdit' => $last,
            'revisionCount' => EntityService::revisionCount($this->type, (int) $id), 'links' => Sections::linkTargets(),
        ]);
    }

    public function save(Request $request, string $id): Response
    {
        $row = EntityService::find($this->type, (int) $id);
        if (!$row) {
            return Response::json(['error' => 'This item no longer exists.'], 404);
        }
        $in = json_decode($request->str('state'), true);
        if (!is_array($in)) {
            return Response::json(['error' => 'The editor sent an unreadable request. Reload the page and try again.'], 400);
        }
        [$state, $errors, $warnings] = EntityService::validate($this->type, $row, $in);
        if ($errors) {
            return Response::json(['error' => 'Please fix the highlighted fields.', 'errors' => $errors, 'warnings' => $warnings], 422);
        }
        EntityService::save($this->type, (int) $id, $state, $request->str('note') ?: 'Saved');
        $fresh = EntityService::find($this->type, (int) $id);
        return Response::json([
            'ok' => true, 'warnings' => $warnings, 'updated_at' => $fresh['updated_at'],
            'url' => EntityService::url($this->def(), $fresh), 'revisions' => EntityService::revisionCount($this->type, (int) $id),
        ]);
    }

    public function preview(Request $request, string $id): Response
    {
        $row = EntityService::find($this->type, (int) $id);
        $in = json_decode($request->str('state'), true);
        if (!$row || !is_array($in)) {
            return Response::json(['error' => 'Preview failed. Reload the page and try again.'], 400);
        }
        [$state, $errors] = EntityService::validate($this->type, $row, $in);
        if ($errors) {
            return Response::json(['error' => 'Fix the highlighted fields to preview.', 'errors' => $errors], 422);
        }
        $token = EntityService::storePreview($this->type, (int) $id, $state);
        return Response::json(['url' => EntityService::url($this->def(), $row) . '?preview=' . $token]);
    }

    /** Re-render all tabs from a posted state (restoring an autosaved draft). */
    public function panels(Request $request, string $id): Response
    {
        $row = EntityService::find($this->type, (int) $id);
        $in = json_decode($request->str('state'), true);
        if (!$row || !is_array($in)) {
            return Response::json(['error' => 'Bad request.'], 400);
        }
        [$state] = EntityService::validate($this->type, $row, $in);
        return Response::json(['html' => View::render('admin/partials/entity-panels', ['def' => $this->def(), 'p' => $state['page'], 'row' => $row])]);
    }

    public function revisions(Request $request, string $id): Response
    {
        return Response::json(['items' => EntityService::revisions($this->type, (int) $id)]);
    }

    public function restore(Request $request, string $id, string $rev): Response
    {
        $row = EntityService::find($this->type, (int) $id);
        $state = EntityService::revisionState($this->type, (int) $id, (int) $rev);
        if (!$row || !$state) {
            return Response::json(['error' => 'That version no longer exists.'], 404);
        }
        [$clean] = EntityService::validate($this->type, $row, $state);
        EntityService::save($this->type, (int) $id, $clean, 'Before restoring an older version');
        ActivityLog::log('restore', $this->type, (int) $id, 'Restored a version from revision #' . (int) $rev);
        return Response::json(['ok' => true]);
    }

    public function delete(Request $request, string $id): Response
    {
        $def = $this->def();
        $row = EntityService::find($this->type, (int) $id);
        if (!$row) {
            return $this->back(admin_url($def['admin']), 'error', 'That item no longer exists.');
        }
        if ($request->str('confirm') !== $row['name']) {
            return $this->back(admin_url($def['admin']), 'error', 'Type the exact name to confirm deleting it.');
        }
        EntityService::delete($this->type, (int) $id);
        return $this->back(admin_url($def['admin']), 'success', "“{$row['name']}” was deleted.");
    }

    /** Drag order of the list (levels, fields; universities' A–Z fallback order). */
    public function reorder(Request $request): Response
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', $request->str('ids')))));
        foreach ($ids as $i => $rid) {
            DB::update($this->def()['table'], ['sort_order' => $i + 1], 'id = ?', [$rid]);
        }
        ActivityLog::log('update', $this->type, null, 'Changed the order of ' . strtolower($this->def()['plural']));
        return Response::json(['ok' => true]);
    }

    /** Show / hide (levels, fields) or publish / unpublish (universities) from the list. */
    public function toggle(Request $request, string $id): Response
    {
        $def = $this->def();
        $row = EntityService::find($this->type, (int) $id);
        if (!$row) {
            return Response::json(['error' => 'Not found.'], 404);
        }
        $live = !EntityService::isLive($def, $row);
        $cols = $def['status'] === 'status' ? ['status' => $live ? 'published' : 'draft'] : ['is_visible' => (int) $live];
        if (!empty($def['schedule']) && $live && (!$row['published_at'] || strtotime((string) $row['published_at']) > time())) {
            $cols['published_at'] = date('Y-m-d H:i:s');
        }
        DB::update($def['table'], $cols, 'id = ?', [(int) $id]);
        ActivityLog::log('update', $this->type, (int) $id, ($live ? 'Published ' : 'Hid ') . "“{$row['name']}”");
        return Response::json(['ok' => true, 'live' => $live]);
    }
}
