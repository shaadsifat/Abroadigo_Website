<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Public reads for the blog, notices and events (PLAN 6.12, 6.13, 19.8, 19.9).
 * "Live" = published, or scheduled with a publish time that has passed (scheduled posts go live on their own).
 */
final class Blog
{
    public const LIVE = "status IN ('published','scheduled') AND published_at IS NOT NULL AND published_at <= NOW()";
    public const LIVE_ALIASED = "p.status IN ('published','scheduled') AND p.published_at IS NOT NULL AND p.published_at <= NOW()";
    public const NOTICE_TYPES = ['general' => 'General', 'intake' => 'Intake', 'deadline' => 'Deadline', 'event' => 'Event', 'office' => 'Office'];
    public const WPM = 200;
    /** rel="prev" / rel="next" links for the page being rendered (read by the layout <head>). */
    public static array $rel = [];

    // ------------------------------------------------------------------ posts

    private const POST_COLS = 'p.id, p.slug, p.title, p.excerpt, p.cover_media_id, p.reading_minutes, p.is_featured, p.published_at, p.updated_at,
        p.category_id, c.name AS cat_name, c.slug AS cat_slug, c.icon AS cat_icon, a.name AS author_name, a.slug AS author_slug, a.photo_media_id AS author_photo';

    private static function postFrom(): string
    {
        return 'FROM posts p LEFT JOIN post_categories c ON c.id = p.category_id LEFT JOIN authors a ON a.id = p.author_id';
    }

    private static function liveP(): string
    {
        return str_replace(['status', 'published_at'], ['p.status', 'p.published_at'], self::LIVE);
    }

    /**
     * Paginated live posts. $o: category, tag, author (ids), q (search), page, per, exclude (ids).
     * @return array{0: array, 1: int} rows, total
     */
    public static function posts(array $o = []): array
    {
        $where = [self::liveP()];
        $args = [];
        if (!empty($o['category'])) {
            $where[] = 'p.category_id = ?';
            $args[] = (int) $o['category'];
        }
        if (!empty($o['author'])) {
            $where[] = 'p.author_id = ?';
            $args[] = (int) $o['author'];
        }
        if (!empty($o['tag'])) {
            $where[] = 'p.id IN (SELECT post_id FROM post_tags WHERE tag_id = ?)';
            $args[] = (int) $o['tag'];
        }
        if (!empty($o['exclude'])) {
            $where[] = 'p.id NOT IN (' . implode(',', array_map('intval', (array) $o['exclude'])) . ')';
        }
        $q = trim((string) ($o['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.body LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($args, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $per = max(1, (int) ($o['per'] ?? 9));
        $page = max(1, (int) ($o['page'] ?? 1));
        $total = (int) DB::value('SELECT COUNT(*) ' . self::postFrom() . " WHERE $w", $args);
        $rows = DB::all('SELECT ' . self::POST_COLS . ' ' . self::postFrom() . " WHERE $w ORDER BY p.published_at DESC, p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args);
        return [$rows, $total];
    }

    /** Hand-picked live posts in the given order; empty or unpublished picks are filled with the newest posts. */
    public static function picks(array $ids, int $n = 3): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $rows = [];
        foreach ($ids as $id) {
            if ($r = DB::one('SELECT ' . self::POST_COLS . ' ' . self::postFrom() . ' WHERE p.id = ? AND ' . self::liveP(), [$id])) {
                $rows[] = $r;
            }
        }
        if (count($rows) < $n) {
            [$more] = self::posts(['per' => $n - count($rows), 'exclude' => array_column($rows, 'id') ?: [0]]);
            $rows = array_merge($rows, $more);
        }
        return array_slice($rows, 0, $n);
    }

    /** The post chosen in the Blog page settings (if live), else the newest live post, for the top of /blog. */
    public static function featured(?int $categoryPick = null): ?array
    {
        if ($categoryPick) {
            $r = DB::one('SELECT ' . self::POST_COLS . ' ' . self::postFrom() . ' WHERE p.id = ? AND ' . self::liveP(), [$categoryPick]);
            if ($r) {
                return $r;
            }
        }
        return DB::one('SELECT ' . self::POST_COLS . ' ' . self::postFrom() . ' WHERE ' . self::liveP() . ' ORDER BY p.published_at DESC, p.id DESC LIMIT 1');
    }

    public static function post(string $slug): ?array
    {
        return DB::one('SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, c.icon AS cat_icon, a.name AS author_name, a.slug AS author_slug,
                               a.photo_media_id AS author_photo, a.bio AS author_bio, a.role_title AS author_role ' . self::postFrom() . ' WHERE p.slug = ?', [$slug]);
    }

    public static function isLivePost(array $p): bool
    {
        return in_array($p['status'], ['published', 'scheduled'], true) && $p['published_at'] && strtotime((string) $p['published_at']) <= time();
    }

    /** Three related posts: same category first, then the newest others. */
    public static function related(array $post, int $n = 3): array
    {
        [$same] = self::posts(['category' => (int) $post['category_id'], 'exclude' => [(int) $post['id']], 'per' => $n]);
        if (count($same) < $n) {
            [$more] = self::posts(['exclude' => array_merge([(int) $post['id']], array_column($same, 'id')), 'per' => $n - count($same)]);
            $same = array_merge($same, $more);
        }
        return $same;
    }

    public static function tags(int $postId): array
    {
        return DB::all('SELECT t.id, t.slug, t.name FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? AND t.is_visible = 1 ORDER BY t.name', [$postId]);
    }

    /** Visible categories with their live post counts (empty ones are kept but flagged). */
    public static function categories(): array
    {
        return DB::all('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND ' . self::liveP() . ') AS n
                          FROM post_categories c WHERE c.is_visible = 1 ORDER BY c.sort_order, c.id');
    }

    /** Previous (older) and next (newer) live posts. */
    public static function neighbours(array $post): array
    {
        $prev = DB::one('SELECT p.slug, p.title FROM posts p WHERE ' . self::liveP() . ' AND (p.published_at < ? OR (p.published_at = ? AND p.id < ?)) ORDER BY p.published_at DESC, p.id DESC LIMIT 1',
            [$post['published_at'], $post['published_at'], $post['id']]);
        $next = DB::one('SELECT p.slug, p.title FROM posts p WHERE ' . self::liveP() . ' AND (p.published_at > ? OR (p.published_at = ? AND p.id > ?)) ORDER BY p.published_at ASC, p.id ASC LIMIT 1',
            [$post['published_at'], $post['published_at'], $post['id']]);
        return [$prev, $next];
    }

    // ------------------------------------------------------------------ article body

    public static function words(string $html): int
    {
        return HtmlSanitizer::words($html);
    }

    public static function readingMinutes(string $html): int
    {
        return max(1, (int) ceil(self::words($html) / self::WPM));
    }

    /**
     * Prepare a saved article for the public page: heading ids + table of contents, the WhatsApp
     * box after the 2nd H2, YouTube "lite" facades, image captions, responsive tables.
     * @return array{0: string, 1: array<int, array{id: string, text: string, level: int}>}
     */
    public static function article(string $html, string $ctaHtml = ''): array
    {
        $html = rich($html);
        $toc = [];
        $used = [];
        $h2 = 0;
        $html = (string) preg_replace_callback('#<(h2|h3)>(.*?)</\1>#s', static function ($m) use (&$toc, &$used, &$h2, $ctaHtml) {
            $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES));
            $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-') ?: 'section';
            $id = $base;
            for ($n = 2; isset($used[$id]); $n++) {
                $id = "$base-$n";
            }
            $used[$id] = true;
            $toc[] = ['id' => $id, 'text' => $text, 'level' => $m[1] === 'h2' ? 2 : 3];
            $before = '';
            if ($m[1] === 'h2' && ++$h2 === 3 && $ctaHtml !== '') {
                $before = $ctaHtml; // after the 2nd section, i.e. just before the 3rd H2
            }
            return $before . '<' . $m[1] . ' id="' . e($id) . '">' . $m[2] . '</' . $m[1] . '>';
        }, $html);
        if ($h2 < 3 && $ctaHtml !== '') {
            $html .= $ctaHtml;
        }
        // YouTube: never load the player until the visitor clicks (PLAN 15.6).
        $html = (string) preg_replace_callback('#<iframe[^>]*src="https://www\.youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{6,20})[^"]*"[^>]*></iframe>#', static function ($m) {
            $id = e($m[1]);
            return '<div class="yt" data-yt="' . $id . '"><img src="https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg" alt="" loading="lazy" decoding="async" width="480" height="360">'
                . '<button class="yt__play" type="button" aria-label="Play video">' . icon('play') . '</button>'
                . '<noscript><a href="https://www.youtube.com/watch?v=' . $id . '">Watch on YouTube</a></noscript></div>';
        }, $html);
        // An image followed by a short italic line = image with caption.
        $html = (string) preg_replace('#<p>(<img [^>]+>)</p>\s*<p><em>([^<]{1,200})</em></p>#', '<figure class="art-fig">$1<figcaption>$2</figcaption></figure>', $html);
        $html = (string) preg_replace('#<p>(<img [^>]+>)</p>#', '<figure class="art-fig">$1</figure>', $html);
        $html = str_replace(['<table>', '</table>'], ['<div class="art-table"><table>', '</table></div>'], $html);
        return [$html, $toc];
    }

    // ------------------------------------------------------------------ notices & events

    private static function liveN(): string
    {
        return str_replace(['status', 'published_at'], ['n.status', 'n.published_at'], self::LIVE);
    }

    public const ACTIVE = '(n.expires_at IS NULL OR n.expires_at > NOW())';

    /**
     * Notices list. $o: type, q, archived (bool), page, per.
     * @return array{0: array, 1: int}
     */
    public static function notices(array $o = []): array
    {
        $where = [self::liveN(), !empty($o['archived']) ? 'n.expires_at IS NOT NULL AND n.expires_at <= NOW()' : self::ACTIVE];
        $args = [];
        if (!empty($o['type']) && isset(self::NOTICE_TYPES[$o['type']])) {
            $where[] = 'n.type = ?';
            $args[] = $o['type'];
        }
        $q = trim((string) ($o['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(n.title LIKE ? OR n.excerpt LIKE ? OR n.body LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($args, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $per = max(1, (int) ($o['per'] ?? 15));
        $page = max(1, (int) ($o['page'] ?? 1));
        $total = (int) DB::value("SELECT COUNT(*) FROM notices n WHERE $w", $args);
        $order = !empty($o['archived']) ? 'n.expires_at DESC' : 'n.is_pinned DESC, n.published_at DESC';
        $rows = DB::all("SELECT n.* FROM notices n WHERE $w ORDER BY $order, n.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args);
        return [$rows, $total];
    }

    public static function archivedCount(): int
    {
        return (int) DB::value('SELECT COUNT(*) FROM notices n WHERE ' . self::liveN() . ' AND n.expires_at IS NOT NULL AND n.expires_at <= NOW()');
    }

    public static function notice(string $slug): ?array
    {
        return DB::one('SELECT n.* FROM notices n WHERE n.slug = ?', [$slug]);
    }

    public static function isLiveNotice(array $n): bool
    {
        return self::isLivePost($n);
    }

    public static function isExpired(array $n): bool
    {
        return !empty($n['expires_at']) && strtotime((string) $n['expires_at']) <= time();
    }

    /** Older / newer live notices for "previous / next". */
    public static function noticeNeighbours(array $n): array
    {
        $prev = DB::one('SELECT n.slug, n.title FROM notices n WHERE ' . self::liveN() . ' AND (n.published_at < ? OR (n.published_at = ? AND n.id < ?)) ORDER BY n.published_at DESC, n.id DESC LIMIT 1',
            [$n['published_at'], $n['published_at'], $n['id']]);
        $next = DB::one('SELECT n.slug, n.title FROM notices n WHERE ' . self::liveN() . ' AND (n.published_at > ? OR (n.published_at = ? AND n.id > ?)) ORDER BY n.published_at ASC, n.id ASC LIMIT 1',
            [$n['published_at'], $n['published_at'], $n['id']]);
        return [$prev, $next];
    }

    /** Newest live notices for sidebars and the home "latest" block (pinned first). */
    public static function latestNotices(int $n = 3): array
    {
        return DB::all('SELECT n.* FROM notices n WHERE ' . self::liveN() . ' AND ' . self::ACTIVE . " ORDER BY n.is_pinned DESC, n.published_at DESC LIMIT $n");
    }

    /** The one notice shown in the site-wide announcement bar (PLAN 6.12). */
    public static function barNotice(): ?array
    {
        static $bar = false;
        if ($bar === false) {
            $bar = DB::one('SELECT n.slug, n.title, n.type FROM notices n WHERE n.show_in_bar = 1 AND ' . self::liveN() . ' AND ' . self::ACTIVE . ' ORDER BY n.published_at DESC LIMIT 1');
        }
        return $bar;
    }

    /** Events = notices of type "event" with a date. */
    public static function events(bool $upcoming, int $limit = 50): array
    {
        $cond = $upcoming ? 'COALESCE(n.event_ends_at, n.event_starts_at) >= NOW()' : 'COALESCE(n.event_ends_at, n.event_starts_at) < NOW()';
        $order = $upcoming ? 'n.event_starts_at ASC' : 'n.event_starts_at DESC';
        return DB::all("SELECT n.* FROM notices n WHERE n.type = 'event' AND n.event_starts_at IS NOT NULL AND " . self::liveN() . " AND $cond ORDER BY $order LIMIT $limit");
    }

    public static function isNew(?string $publishedAt): bool
    {
        return $publishedAt !== null && strtotime($publishedAt) > time() - 7 * 86400;
    }

    // ------------------------------------------------------------------ small formatting helpers

    public static function date(?string $dt, string $fmt = 'j M Y'): string
    {
        return $dt ? date($fmt, (int) strtotime($dt)) : '';
    }

    /** Page links for server-side pagination: [prev, next, pages] with ?page=N (page 1 = clean URL). */
    public static function pager(string $base, int $page, int $total, int $per, array $query = []): array
    {
        $pages = max(1, (int) ceil($total / $per));
        $link = static function (int $n) use ($base, $query): string {
            $q = array_filter($query + ($n > 1 ? ['page' => $n] : []), static fn ($v) => $v !== '' && $v !== null);
            unset($q['page']);
            if ($n > 1) {
                $q['page'] = $n;
            }
            return $base . ($q ? '?' . http_build_query($q) : '');
        };
        return [
            'page' => $page, 'pages' => $pages, 'total' => $total, 'per' => $per,
            'prev' => $page > 1 ? $link($page - 1) : null,
            'next' => $page < $pages ? $link($page + 1) : null,
            'link' => $link,
        ];
    }
}
