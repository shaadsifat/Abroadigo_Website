<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\ErrorPages;
use App\Core\Request;
use App\Core\Response;

/** Friendly screen for sidebar items that are built in a later phase. */
final class PlaceholderController extends Controller
{
    public function show(Request $request, string $screen): Response
    {
        foreach (require base_path('app/config/admin_nav.php') as $section) {
            foreach ($section['items'] as $item) {
                if ($item['key'] === $screen && isset($item['phase'])) {
                    if (!Auth::hasRole(...$item['roles'])) {
                        return ErrorPages::forbidden($request);
                    }
                    return $this->admin('placeholder', ['item' => $item]);
                }
            }
        }
        return ErrorPages::notFound($request);
    }
}
