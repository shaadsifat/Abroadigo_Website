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

/** /notices/{slug} and /notices/feed.xml (PLAN 6.12). /notices and /events are section pages. */
final class NoticeController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        $row = Blog::notice($slug);
        $preview = $row ? EntityService::preview('notice', (string) ($request->query['preview'] ?? '')) : null;
        if ($preview && $preview['id'] !== (int) $row['id']) {
            $preview = null;
        }
        if (!$row || (!$preview && !Blog::isLiveNotice($row))) {
            return ErrorPages::notFound($request);
        }
        $state = $preview ? $preview['state'] : EntityService::state('notice', (int) $row['id']);
        $n = array_replace($row, $state['page'], ['id' => (int) $row['id'], 'slug' => $row['slug'], 'published_at' => $row['published_at'] ?: date('Y-m-d H:i:s')]);
        foreach (['event_starts_at', 'event_ends_at', 'expires_at'] as $k) {
            $n[$k] = ($n[$k] ?? '') !== '' ? date('Y-m-d H:i:s', strtotime((string) $n[$k])) : null;
        }
        $seo = $state['seo'];
        $expired = Blog::isExpired($n);
        $robots = $preview ? 'noindex, nofollow' : ($expired && $n['noindex_after_expiry'] ? 'noindex, follow' : BlogController::robots($seo));
        $file = $n['attachment_file_id'] ? DB::one('SELECT * FROM files WHERE id = ?', [(int) $n['attachment_file_id']]) : null;
        $data = [
            'n' => $n, 'att' => $file, 'expired' => $expired, 'title' => ptx($n['title']),
            'metaTitle' => $seo['meta_title'] !== '' ? $seo['meta_title'] : null,
            'description' => $seo['meta_description'] !== '' ? $seo['meta_description'] : BlogController::cut(ptx($n['excerpt'] ?? '') ?: ptx(strip_tags((string) $n['body']))),
            'ogTitle' => $seo['og_title'] ?: null, 'ogDescription' => $seo['og_description'] ?: null,
            'ogImage' => og_image_url(($seo['og_media_id'] ?: $n['image_media_id']) ? (int) ($seo['og_media_id'] ?: $n['image_media_id']) : null),
            'canonical' => $seo['canonical_url'] ?: url('/notices/' . $row['slug']),
            'robots' => $robots, 'schemaExtra' => $seo['schema_extra'] ?? '',
            'previewNote' => $preview ? 'Preview with your unsaved changes — visitors do not see this yet.' : null,
        ];
        return Response::html(View::render('site/pages/notice', array_filter($data, static fn ($v) => $v !== null)), 200, $preview ? Response::CACHE_PRIVATE : Response::CACHE_PUBLIC);
    }

    public function feed(Request $request): Response
    {
        [$rows] = Blog::notices(['per' => 20]);
        $site = (string) setting('general.site_name', 'Abroadigo Education');
        $x = new \XMLWriter();
        $x->openMemory();
        $x->startDocument('1.0', 'UTF-8');
        $x->startElement('rss');
        $x->writeAttribute('version', '2.0');
        $x->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
        $x->startElement('channel');
        $x->writeElement('title', $site . ' — Notices');
        $x->writeElement('link', url('/notices'));
        $x->writeElement('description', 'Intake openings, deadlines, office hours and events from ' . $site . '.');
        $x->writeElement('language', 'en');
        $x->startElement('atom:link');
        $x->writeAttribute('href', url('/notices/feed.xml'));
        $x->writeAttribute('rel', 'self');
        $x->writeAttribute('type', 'application/rss+xml');
        $x->endElement();
        foreach ($rows as $r) {
            $x->startElement('item');
            $x->writeElement('title', ptx($r['title']));
            $x->writeElement('link', url('/notices/' . $r['slug']));
            $x->startElement('guid');
            $x->writeAttribute('isPermaLink', 'true');
            $x->text(url('/notices/' . $r['slug']));
            $x->endElement();
            $x->writeElement('pubDate', date(DATE_RSS, strtotime((string) $r['published_at'])));
            $x->writeElement('category', Blog::NOTICE_TYPES[$r['type']] ?? 'General');
            $x->writeElement('description', ptx($r['excerpt'] ?? ''));
            $x->endElement();
        }
        $x->endElement();
        $x->endElement();
        $x->endDocument();
        return (new Response($x->outputMemory(), 200, Response::CACHE_PUBLIC))->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
