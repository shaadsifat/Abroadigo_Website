<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\Blog;
use App\Services\HtmlSanitizer;

/** Blog posts (PLAN 10.8): filterable list + the shared entity editor. */
final class PostsController extends EntityController
{
    protected string $type = 'post';

    public function index(Request $request): Response
    {
        $status = (string) ($request->query['status'] ?? '');
        $cat = (int) ($request->query['category'] ?? 0);
        $q = trim((string) ($request->query['q'] ?? ''));
        $where = ['1'];
        $args = [];
        if ($status === 'published') {
            $where[] = Blog::LIVE_ALIASED;
        } elseif ($status === 'scheduled') {
            $where[] = "p.status = 'scheduled' AND p.published_at > NOW()";
        } elseif ($status === 'draft') {
            $where[] = "p.status = 'draft'";
        }
        if ($cat) {
            $where[] = 'p.category_id = ?';
            $args[] = $cat;
        }
        if ($q !== '') {
            $where[] = '(p.title LIKE ? OR p.slug LIKE ?)';
            array_push($args, "%$q%", "%$q%");
        }
        $rows = DB::all('SELECT p.id, p.slug, p.title, p.status, p.published_at, p.updated_at, p.cover_media_id, p.is_featured, p.body, p.reading_minutes,
                                c.name AS cat_name, a.name AS author_name
                           FROM posts p LEFT JOIN post_categories c ON c.id = p.category_id LEFT JOIN authors a ON a.id = p.author_id
                          WHERE ' . implode(' AND ', $where) . ' ORDER BY (p.status = \'draft\') DESC, p.published_at DESC, p.id DESC', $args);
        foreach ($rows as &$r) {
            $r['words'] = HtmlSanitizer::words((string) $r['body']);
            $r['state'] = Blog::isLivePost($r) ? 'published' : ($r['status'] === 'draft' ? 'draft' : 'scheduled');
            unset($r['body']);
        }
        unset($r);
        $counts = DB::one("SELECT COUNT(*) AS all_n,
                                  SUM(p.status = 'draft') AS draft,
                                  SUM(p.status = 'scheduled' AND p.published_at > NOW()) AS scheduled,
                                  SUM(" . Blog::LIVE_ALIASED . ') AS published FROM posts p');
        return $this->admin('posts', [
            'rows' => $rows, 'def' => $this->def(), 'status' => $status, 'cat' => $cat, 'q' => $q, 'counts' => $counts,
            'cats' => DB::all('SELECT id, name FROM post_categories ORDER BY sort_order, id'),
        ]);
    }
}
