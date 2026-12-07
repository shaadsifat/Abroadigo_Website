<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\DB;
use App\Core\ErrorPages;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\Blog;
use App\Services\EntityService;
use App\Services\PageService;

/** /blog/{slug}, /blog/category|tag|author/{slug}, /feed.xml, /api/blog-cards (PLAN 6.13, 19.8). /blog itself is a section page. */
final class BlogController extends Controller
{
    public const PER = 9;

    public function post(Request $request, string $slug): Response
    {
        $row = Blog::post($slug);
        $preview = $row ? EntityService::preview('post', (string) ($request->query['preview'] ?? '')) : null;
        if ($preview && $preview['id'] !== (int) $row['id']) {
            $preview = null;
        }
        if (!$row || (!$preview && !Blog::isLivePost($row))) {
            return ErrorPages::notFound($request);
        }
        $state = $preview ? $preview['state'] : EntityService::state('post', (int) $row['id']);
        $p = array_replace($row, $state['page'], ['id' => (int) $row['id'], 'slug' => $row['slug']]);
        if ($preview) {
            $cat = DB::one('SELECT name, slug, icon FROM post_categories WHERE id = ?', [(int) $p['category_id']]);
            $au = DB::one('SELECT name, slug, photo_media_id, bio, role_title FROM authors WHERE id = ?', [(int) $p['author_id']]);
            $p['cat_name'] = $cat['name'] ?? null; $p['cat_slug'] = $cat['slug'] ?? null; $p['cat_icon'] = $cat['icon'] ?? null;
            $p['author_name'] = $au['name'] ?? null; $p['author_slug'] = $au['slug'] ?? null; $p['author_photo'] = $au['photo_media_id'] ?? null;
            $p['author_bio'] = $au['bio'] ?? null; $p['author_role'] = $au['role_title'] ?? null;
            $p['published_at'] = $row['published_at'] ?: date('Y-m-d H:i:s');
        }
        $seo = $state['seo'];
        $title = ptx($p['title']);
        $desc = $seo['meta_description'] !== '' ? $seo['meta_description'] : self::cut(ptx($p['excerpt'] ?? '') ?: ptx(strip_tags((string) $p['body'])));
        $data = [
            'p' => $p, 'title' => $title,
            'metaTitle' => $seo['meta_title'] !== '' ? $seo['meta_title'] : null,
            'description' => $desc,
            'ogTitle' => $seo['og_title'] ?: null, 'ogDescription' => $seo['og_description'] ?: null,
            'ogImage' => og_image_url(($seo['og_media_id'] ?: $p['cover_media_id']) ? (int) ($seo['og_media_id'] ?: $p['cover_media_id']) : null),
            'canonical' => $seo['canonical_url'] ?: url('/blog/' . $row['slug']),
            'robots' => $preview ? 'noindex, nofollow' : self::robots($seo),
            'schemaExtra' => $seo['schema_extra'] ?? '',
            'previewNote' => $preview ? 'Preview with your unsaved changes — visitors do not see this yet.' : null,
        ];
        return Response::html(View::render('site/pages/post', array_filter($data, static fn ($v) => $v !== null)), 200, $preview ? Response::CACHE_PRIVATE : Response::CACHE_PUBLIC);
    }

    public function category(Request $request, string $slug): Response
    {
        $c = DB::one('SELECT * FROM post_categories WHERE slug = ?', [$slug]);
        if (!$c || !$c['is_visible']) {
            return ErrorPages::notFound($request);
        }
        $page = max(1, (int) ($request->query['page'] ?? 1));
        // Featured = the admin's pick, else the newest post in this category. Never repeated in the grid.
        $pick = $c['featured_post_id'] ? Blog::featured((int) $c['featured_post_id']) : null;
        if (!$pick || (int) $pick['id'] !== (int) $c['featured_post_id']) {
            [$first] = Blog::posts(['category' => (int) $c['id'], 'per' => 1]);
            $pick = $first[0] ?? null;
        }
        $exclude = $pick ? [(int) $pick['id']] : [];
        $featured = $page === 1 ? $pick : null;
        [$rows, $total] = Blog::posts(['category' => (int) $c['id'], 'page' => $page, 'per' => self::PER, 'exclude' => $exclude]);
        $faqs = DB::all("SELECT question AS q, answer AS a FROM faqs WHERE scope_type = 'post_category' AND scope_id = ? AND is_visible = 1 ORDER BY sort_order, id", [(int) $c['id']]);
        return $this->listing($request, [
            'kind' => 'category', 'item' => $c, 'h1' => ptx($c['page_title'] ?: $c['name']), 'name' => $c['name'],
            'intro' => rich($c['intro']), 'bottom' => rich($c['bottom_text']), 'banner' => $c['banner_media_id'], 'faqs' => $faqs,
            'featured' => $featured, 'rows' => $rows, 'total' => $total, 'page' => $page, 'base' => '/blog/category/' . $c['slug'],
            'desc' => ptx($c['description'] ?? ''), 'indexable' => ($total + count($exclude)) > 0, 'seoId' => $c['seo_id'],
        ]);
    }

    public function tag(Request $request, string $slug): Response
    {
        $t = DB::one('SELECT * FROM tags WHERE slug = ? AND is_visible = 1', [$slug]);
        if (!$t) {
            return ErrorPages::notFound($request);
        }
        $page = max(1, (int) ($request->query['page'] ?? 1));
        [$rows, $total] = Blog::posts(['tag' => (int) $t['id'], 'page' => $page, 'per' => self::PER]);
        return $this->listing($request, [
            'kind' => 'tag', 'item' => $t, 'h1' => 'Posts tagged “' . $t['name'] . '”', 'name' => $t['name'], 'intro' => '', 'bottom' => '', 'banner' => null, 'faqs' => [],
            'featured' => null, 'rows' => $rows, 'total' => $total, 'page' => $page, 'base' => '/blog/tag/' . $t['slug'],
            'desc' => ptx($t['description'] ?? '') ?: 'Guides about ' . $t['name'] . ' from Abroadigo Education counsellors.',
            'indexable' => $t['is_indexed'] && $total > 0, 'seoId' => $t['seo_id'],
        ]);
    }

    public function author(Request $request, string $slug): Response
    {
        $a = DB::one('SELECT * FROM authors WHERE slug = ? AND is_visible = 1', [$slug]);
        if (!$a) {
            return ErrorPages::notFound($request);
        }
        $page = max(1, (int) ($request->query['page'] ?? 1));
        [$rows, $total] = Blog::posts(['author' => (int) $a['id'], 'page' => $page, 'per' => self::PER]);
        return $this->listing($request, [
            'kind' => 'author', 'item' => $a, 'h1' => $a['name'], 'name' => $a['name'], 'intro' => '', 'bottom' => '', 'banner' => null, 'faqs' => [],
            'featured' => null, 'rows' => $rows, 'total' => $total, 'page' => $page, 'base' => '/blog/author/' . $a['slug'],
            'desc' => self::cut(ptx($a['bio'] ?? '') ?: 'Articles by ' . $a['name'] . ' at Abroadigo Education.'), 'indexable' => $total > 0, 'seoId' => $a['seo_id'],
        ]);
    }

    private function listing(Request $request, array $v): Response
    {
        $pg = Blog::pager($v['base'], $v['page'], $v['total'], self::PER);
        if ($v['page'] > $pg['pages']) {
            return ErrorPages::notFound($request);
        }
        $seo = PageService::seoArray($v['seoId'] ? DB::one('SELECT * FROM seo_meta WHERE id = ?', [(int) $v['seoId']]) : null);
        $robots = !$v['indexable'] ? 'noindex, follow' : self::robots($seo);
        Blog::$rel = array_filter(['prev' => $pg['prev'] ? url($pg['prev']) : null, 'next' => $pg['next'] ? url($pg['next']) : null]);
        $data = $v + [
            'pg' => $pg, 'title' => ptx($v['h1']) . ($v['page'] > 1 ? ' — page ' . $v['page'] : ''),
            'metaTitle' => $seo['meta_title'] !== '' && $v['page'] === 1 ? $seo['meta_title'] : null,
            'description' => $seo['meta_description'] !== '' ? $seo['meta_description'] : self::cut($v['desc']),
            'ogImage' => og_image_url($seo['og_media_id'] ?: ($v['banner'] ? (int) $v['banner'] : null)),
            'canonical' => $seo['canonical_url'] && $v['page'] === 1 ? $seo['canonical_url'] : url($v['page'] > 1 ? $pg['link']($v['page']) : $v['base']),
            'robots' => $robots, 'schemaExtra' => $seo['schema_extra'] ?? '',
        ];
        return Response::html(View::render('site/pages/blog-list', array_filter($data, static fn ($x) => $x !== null)));
    }

    /** "Load more" on /blog and category pages: the next page of cards as HTML (PLAN 6.13). */
    public function cards(Request $request): Response
    {
        $page = max(2, (int) ($request->query['page'] ?? 2));
        $o = ['page' => $page, 'per' => self::PER, 'q' => (string) ($request->query['q'] ?? '')];
        if (!empty($request->query['category'])) {
            $o['category'] = (int) $request->query['category'];
        }
        if (!empty($request->query['exclude'])) {
            $o['exclude'] = array_map('intval', explode(',', (string) $request->query['exclude']));
        }
        [$rows, $total] = Blog::posts($o);
        $html = '';
        foreach ($rows as $i => $r) {
            $html .= View::render('site/partials/post-card', ['r' => $r, 'i' => $i]);
        }
        return Response::json(['html' => $html, 'more' => $page * self::PER < $total, 'page' => $page]);
    }

    /** RSS 2.0 feed of the newest 20 live posts. */
    public function feed(Request $request): Response
    {
        [$rows] = Blog::posts(['per' => 20]);
        $site = (string) setting('general.site_name', 'Abroadigo Education');
        $x = new \XMLWriter();
        $x->openMemory();
        $x->startDocument('1.0', 'UTF-8');
        $x->startElement('rss');
        $x->writeAttribute('version', '2.0');
        $x->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
        $x->startElement('channel');
        $x->writeElement('title', $site . ' — Blog');
        $x->writeElement('link', url('/blog'));
        $x->writeElement('description', 'Guides for studying in Malaysia from ' . $site . '.');
        $x->writeElement('language', 'en');
        $x->startElement('atom:link');
        $x->writeAttribute('href', url('/feed.xml'));
        $x->writeAttribute('rel', 'self');
        $x->writeAttribute('type', 'application/rss+xml');
        $x->endElement();
        if ($rows) {
            $x->writeElement('lastBuildDate', date(DATE_RSS, strtotime((string) $rows[0]['published_at'])));
        }
        foreach ($rows as $r) {
            $x->startElement('item');
            $x->writeElement('title', ptx($r['title']));
            $x->writeElement('link', url('/blog/' . $r['slug']));
            $x->startElement('guid');
            $x->writeAttribute('isPermaLink', 'true');
            $x->text(url('/blog/' . $r['slug']));
            $x->endElement();
            $x->writeElement('pubDate', date(DATE_RSS, strtotime((string) $r['published_at'])));
            if ($r['cat_name']) {
                $x->writeElement('category', $r['cat_name']);
            }
            $x->writeElement('description', ptx($r['excerpt'] ?? ''));
            $x->endElement();
        }
        $x->endElement();
        $x->endElement();
        $x->endDocument();
        return (new Response($x->outputMemory(), 200, Response::CACHE_PUBLIC))->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public static function robots(array $seo): ?string
    {
        return !$seo['robots_index'] || !$seo['robots_follow']
            ? ($seo['robots_index'] ? 'index' : 'noindex') . ', ' . ($seo['robots_follow'] ? 'follow' : 'nofollow') : null;
    }

    public static function cut(string $s, int $max = 158): string
    {
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
        return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max - 3), ' ,.;') . '…' : $s;
    }
}
