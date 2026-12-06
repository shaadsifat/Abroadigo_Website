<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Services\PopupService;

/** Popup impressions / clicks / dismissals via navigator.sendBeacon (no cookies, rate-limited). */
final class PopupController extends Controller
{
    public function event(Request $request): Response
    {
        $id = (int) ($request->post['id'] ?? 0);
        $type = (string) ($request->post['e'] ?? '');
        if ($id > 0 && in_array($type, ['impression', 'click', 'dismiss'], true)
            && RateLimiter::hit('pop:' . $request->ip(), 60, 3600)) {
            PopupService::count($id, $type);
        }
        return new Response('', 204);
    }
}
