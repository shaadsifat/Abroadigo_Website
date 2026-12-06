<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\ErrorPages;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\PageService;

/** Public pages built with the section builder: /{slug}, plus ?preview=token for signed-in admins. */
final class PageController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        return self::render($request, $slug) ?? ErrorPages::notFound($request);
    }

    /** Shared with HomeController. Returns null when there is no such page. */
    public static function render(Request $request, string $slug): ?Response
    {
        $token = (string) ($request->query['preview'] ?? '');
        $preview = $token !== '' ? PageService::preview($token) : null;

        if ($preview) {
            $page = PageService::find((int) $preview['page_id']);
            if (!$page || $page['slug'] !== $slug && $preview['state']['page']['slug'] !== $slug) {
                return null;
            }
            $state = $preview['state'];
            $sections = $state['sections'];
            $seo = $state['seo'];
            $page = array_replace($page, $state['page']);
        } else {
            $page = PageService::published($slug);
            if (!$page) {
                return null;
            }
            $sections = PageService::publicSections((int) $page['id']);
            $seo = PageService::seoArray($page['seo_id'] ? \App\Core\DB::one('SELECT * FROM seo_meta WHERE id = ?', [(int) $page['seo_id']]) : null);
        }

        $robots = null;
        if (!$seo['robots_index'] || !$seo['robots_follow']) {
            $robots = ($seo['robots_index'] ? 'index' : 'noindex') . ', ' . ($seo['robots_follow'] ? 'follow' : 'nofollow');
        }
        $data = [
            'page' => $page, 'sections' => $sections, 'preview' => (bool) $preview,
            'title' => $page['title'],
            'metaTitle' => $seo['meta_title'] !== '' ? $seo['meta_title'] : null,
            'description' => $seo['meta_description'] !== '' ? $seo['meta_description'] : null,
            'ogTitle' => $seo['og_title'] ?: null, 'ogDescription' => $seo['og_description'] ?: null,
            'ogImage' => og_image_url($seo['og_media_id'] ?: ($page['hero_media_id'] ?? null)),
            'canonical' => $seo['canonical_url'] ?: null,
            'robots' => $preview ? 'noindex, nofollow' : $robots,
            'schemaExtra' => $seo['schema_extra'] ?? '',
            'previewNote' => $preview ? 'Preview with your unsaved changes — visitors do not see this yet.' : null,
            'hideCta' => $page['template'] === 'contact',
        ];
        // Thank-you page after a form: "Continue on WhatsApp" with the visitor's details (PLAN 8.1). Private.
        $leadWa = $page['template'] === 'thank-you' ? \App\Core\Session::get('lead_wa') : null;
        if (is_string($leadWa) && $leadWa !== '') {
            $data['leadWa'] = $leadWa;
            $data['leadName'] = (string) \App\Core\Session::get('lead_name', '');
            $data['robots'] = 'noindex, nofollow';
        }
        $html = View::render('site/pages/page', array_filter($data, static fn ($v) => $v !== null));
        // Previews are private and never cached.
        return Response::html($html, 200, $preview || isset($data['leadWa']) ? Response::CACHE_PRIVATE : Response::CACHE_PUBLIC);
    }
}
