<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\ActivityLog;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\Blog;

/** Notices (PLAN 10.7): list with type filter, pinned first, "show in bar" switch + the shared entity editor. */
final class NoticesController extends EntityController
{
    protected string $type = 'notice';

    public function index(Request $request): Response
    {
        $type = (string) ($request->query['type'] ?? '');
        $q = trim((string) ($request->query['q'] ?? ''));
        $where = ['1'];
        $args = [];
        if (isset(Blog::NOTICE_TYPES[$type])) {
            $where[] = 'n.type = ?';
            $args[] = $type;
        }
        if ($q !== '') {
            $where[] = '(n.title LIKE ? OR n.slug LIKE ?)';
            array_push($args, "%$q%", "%$q%");
        }
        $rows = DB::all('SELECT n.id, n.slug, n.title, n.type, n.status, n.published_at, n.expires_at, n.is_pinned, n.is_important, n.show_in_bar,
                                n.event_starts_at, n.attachment_file_id FROM notices n
                          WHERE ' . implode(' AND ', $where) . ' ORDER BY n.is_pinned DESC, (n.status = \'draft\') DESC, n.published_at DESC, n.id DESC', $args);
        foreach ($rows as &$r) {
            $r['state'] = Blog::isExpired($r) ? 'expired' : (Blog::isLiveNotice($r) ? 'published' : ($r['status'] === 'draft' ? 'draft' : 'scheduled'));
        }
        unset($r);
        $counts = array_column(DB::all('SELECT type, COUNT(*) AS n FROM notices GROUP BY type'), 'n', 'type');
        return $this->admin('notices', ['rows' => $rows, 'def' => $this->def(), 'type' => $type, 'q' => $q, 'counts' => $counts, 'bar' => Blog::barNotice()]);
    }

    /** Announcement bar on/off from the list. Only one notice is shown at a time (the newest). */
    public function bar(Request $request, string $id): Response
    {
        $row = DB::one('SELECT id, title, show_in_bar FROM notices WHERE id = ?', [(int) $id]);
        if (!$row) {
            return Response::json(['error' => 'Not found.'], 404);
        }
        $on = !$row['show_in_bar'];
        DB::update('notices', ['show_in_bar' => (int) $on], 'id = ?', [(int) $id]);
        ActivityLog::log('update', 'notice', (int) $id, ($on ? 'Showed “' : 'Removed “') . $row['title'] . ($on ? '” in the announcement bar' : '” from the announcement bar'));
        return Response::json(['ok' => true, 'on' => $on]);
    }
}
