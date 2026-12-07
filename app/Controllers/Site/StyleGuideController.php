<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\SiteData;

/** Living style guide of every public component (PLAN 23 Phase 2). noindex. */
final class StyleGuideController extends Controller
{
    public function index(Request $request): Response
    {
        if (!\App\Core\Auth::id()) { // developer reference: only for signed-in admins on the live site
            return \App\Core\ErrorPages::notFound($request);
        }
        return $this->page('pages/style-guide', [
            'unis' => SiteData::universities(),
            'levels' => SiteData::levels(),
            'fields' => SiteData::fields(),
            // Newest image that has a hero crop (art-directed), else the newest image at all.
            'demo' => \App\Core\DB::one("SELECT m.id, (SELECT crop_key FROM media_variants v WHERE v.media_id = m.id AND v.crop_key = 'hero_slide' LIMIT 1) AS crop FROM media m ORDER BY (SELECT COUNT(*) FROM media_variants v WHERE v.media_id = m.id AND v.crop_key = 'hero_slide') DESC, m.id DESC LIMIT 1"),
        ]);
    }
}
