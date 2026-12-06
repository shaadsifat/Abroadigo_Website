<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\DB;
use App\Core\ErrorPages;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\Catalog;
use App\Services\EntityService;
use App\Services\PageService;

/**
 * /universities/{slug}, /study-levels/{slug}, /fields-of-study/{slug}, /services/{slug} (PLAN 6.5, 6.6, 6.8, 6.10).
 * ?preview=token shows an admin's unsaved changes (private, noindex).
 */
final class CollectionController extends Controller
{
    public function university(Request $request, string $slug): Response
    {
        return $this->show($request, 'university', $slug);
    }

    public function level(Request $request, string $slug): Response
    {
        return $this->show($request, 'level', $slug);
    }

    public function field(Request $request, string $slug): Response
    {
        return $this->show($request, 'field', $slug);
    }

    public function service(Request $request, string $slug): Response
    {
        return $this->show($request, 'service', $slug);
    }

    private function show(Request $request, string $type, string $slug): Response
    {
        $def = EntityService::def($type);
        $row = DB::one("SELECT * FROM {$def['table']} WHERE slug = ?", [$slug]);
        $preview = $row ? EntityService::preview($type, (string) ($request->query['preview'] ?? '')) : null;
        if ($preview && $preview['id'] !== (int) $row['id']) {
            $preview = null;
        }
        if (!$row || (!$preview && !EntityService::isLive($def, $row))) {
            return ErrorPages::notFound($request);
        }
        // The same state shape for live and preview: page fields + SEO.
        $state = $preview ? $preview['state'] : EntityService::state($type, (int) $row['id']);
        $p = $state['page'];
        $p['id'] = (int) $row['id'];
        if ($preview) {
            $p['slug'] = $row['slug']; // the address only changes after saving
        }
        $seo = $state['seo'];
        $title = (string) $p[$def['title_key']];

        $robots = null;
        if (!$seo['robots_index'] || !$seo['robots_follow']) {
            $robots = ($seo['robots_index'] ? 'index' : 'noindex') . ', ' . ($seo['robots_follow'] ? 'follow' : 'nofollow');
        }
        $imageId = $seo['og_media_id'] ?: ($p[$def['image_key']] ?? null);
        $data = [
            'p' => $p, 'def' => $def, 'title' => $title,
            'metaTitle' => $seo['meta_title'] !== '' ? $seo['meta_title'] : null,
            'description' => $seo['meta_description'] !== '' ? $seo['meta_description'] : $this->autoDescription($type, $p),
            'ogTitle' => $seo['og_title'] ?: null, 'ogDescription' => $seo['og_description'] ?: null,
            'ogImage' => og_image_url($imageId ? (int) $imageId : null),
            'canonical' => $seo['canonical_url'] ?: url('/' . $def['public'] . $row['slug']),
            'robots' => $preview ? 'noindex, nofollow' : $robots,
            'schemaExtra' => $seo['schema_extra'] ?? '',
            'previewNote' => $preview ? 'Preview with your unsaved changes — visitors do not see this yet.' : null,
            'levelNames' => Catalog::levelNames(), 'fieldNames' => Catalog::fieldNames(),
        ];
        $html = View::render('site/pages/' . $type, array_filter($data, static fn ($v) => $v !== null));
        return Response::html($html, 200, $preview ? Response::CACHE_PRIVATE : Response::CACHE_PUBLIC);
    }

    /** A sensible meta description when the admin left it empty. */
    private function autoDescription(string $type, array $p): string
    {
        $src = match ($type) {
            'university' => pt($p['card_excerpt'] ?? '') ?: 'Study at ' . $p['name'] . ' in Malaysia with free guidance from Abroadigo Education — programmes, entry requirements, intakes and campus life.',
            'level' => pt($p['short_text'] ?? '') . ' ' . html_entity_decode(pt($p['who_for'] ?? '')),
            'service' => pt($p['summary'] ?? '') . ' Free guidance from Abroadigo Education — ask us on WhatsApp.',
            default => pt($p['subtitle'] ?? '') . '. ' . 'Explore subjects, career directions and Malaysian universities with Abroadigo Education.',
        };
        $src = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($src))) ?? '');
        return mb_strlen($src) > 158 ? rtrim(mb_substr($src, 0, 155), ' ,.;') . '…' : $src;
    }
}
