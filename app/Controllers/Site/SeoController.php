<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\Blog;

/** /sitemap.xml and /robots.txt, built from live content on every request (cached by the page cache headers). */
final class SeoController extends Controller
{
    /** Everything public and indexable: pages, universities, levels, fields, posts, categories, notices. */
    public function sitemap(Request $request): Response
    {
        $noIndex = 'LEFT JOIN seo_meta s ON s.id = t.seo_id WHERE COALESCE(s.robots_index, 1) = 1';
        $urls = [];
        $add = static function (string $path, ?string $mod) use (&$urls): void {
            $urls[$path] = $mod;
        };
        foreach (DB::all("SELECT t.slug, t.updated_at FROM pages t $noIndex AND t.status = 'published' AND t.template <> 'thank-you' ORDER BY t.id") as $r) {
            $add($r['slug'] === '' ? '/' : '/' . $r['slug'], $r['updated_at']);
        }
        foreach (DB::all("SELECT t.slug, t.updated_at FROM universities t $noIndex AND t.status = 'published' ORDER BY t.sort_order, t.name") as $r) {
            $add('/universities/' . $r['slug'], $r['updated_at']);
        }
        foreach (DB::all("SELECT t.slug, t.updated_at FROM programme_levels t $noIndex AND t.is_visible = 1 ORDER BY t.sort_order") as $r) {
            $add('/study-levels/' . $r['slug'], $r['updated_at']);
        }
        foreach (DB::all("SELECT t.slug, t.updated_at FROM study_fields t $noIndex AND t.is_visible = 1 ORDER BY t.sort_order") as $r) {
            $add('/fields-of-study/' . $r['slug'], $r['updated_at']);
        }
        foreach (DB::all("SELECT t.slug, t.updated_at FROM posts t $noIndex AND " . str_replace(['status', 'published_at'], ['t.status', 't.published_at'], Blog::LIVE) . ' ORDER BY t.published_at DESC') as $r) {
            $add('/blog/' . $r['slug'], $r['updated_at']);
        }
        foreach (DB::all("SELECT t.slug, MAX(p.updated_at) AS updated_at FROM post_categories t JOIN posts p ON p.category_id = t.id AND " . str_replace(['status', 'published_at'], ['p.status', 'p.published_at'], Blog::LIVE) . " $noIndex AND t.is_visible = 1 GROUP BY t.id, t.slug") as $r) {
            $add('/blog/category/' . $r['slug'], $r['updated_at']);
        }
        foreach (DB::all("SELECT t.slug, t.updated_at FROM notices t $noIndex AND " . str_replace(['status', 'published_at'], ['t.status', 't.published_at'], Blog::LIVE) . ' ORDER BY t.published_at DESC LIMIT 500') as $r) {
            $add('/notices/' . $r['slug'], $r['updated_at']);
        }

        $x = new \XMLWriter();
        $x->openMemory();
        $x->startDocument('1.0', 'UTF-8');
        $x->startElement('urlset');
        $x->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($urls as $path => $mod) {
            $x->startElement('url');
            $x->writeElement('loc', url($path));
            if ($mod) {
                $x->writeElement('lastmod', date('Y-m-d', strtotime((string) $mod)));
            }
            $x->endElement();
        }
        $x->endElement();
        $x->endDocument();
        return (new Response($x->outputMemory(), 200, Response::CACHE_PUBLIC))->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(Request $request): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin/',
            'Disallow: /api/',
            'Disallow: /search',
            'Disallow: /thank-you',
            'Disallow: /style-guide',
            'Disallow: /*?preview=',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
            '',
        ];
        return (new Response(implode("\n", $lines), 200, Response::CACHE_PUBLIC))->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
