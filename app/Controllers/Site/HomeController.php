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
        return $this->page('pages/home-holding', ['unis' => \App\Services\SiteData::universities()]);
    }
}
