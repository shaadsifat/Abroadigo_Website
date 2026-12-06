<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;

final class HomeController extends Controller
{
    /** Phase 1: a branded holding page. The real home page arrives in Phase 5. */
    public function index(Request $request): Response
    {
        // A preview of the home page from the section builder, or the live home page once it has sections.
        if (isset($request->query['preview']) || \App\Core\DB::value("SELECT COUNT(*) FROM page_sections s JOIN pages p ON p.id = s.page_id WHERE p.slug = '' AND s.is_visible = 1")) {
            $res = PageController::render($request, '');
            if ($res) {
                return $res;
            }
        }
        return $this->page('pages/home-holding', ['unis' => \App\Services\SiteData::universities()]);
    }
}
