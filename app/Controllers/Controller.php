<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    /** Render an admin screen inside the admin layout. */
    protected function admin(string $screen, array $data = []): Response
    {
        return Response::html(View::render('admin/screens/' . $screen, $data), 200, Response::CACHE_PRIVATE);
    }

    /** Render a public page (cacheable HTML with ETag). */
    protected function page(string $template, array $data = [], int $status = 200): Response
    {
        return Response::html(View::render('site/' . $template, $data), $status, Response::CACHE_PUBLIC);
    }

    protected function back(string $to, string $type = 'success', ?string $message = null): Response
    {
        if ($message !== null) {
            Session::flash($type, $message);
        }
        return Response::redirect($to, 303);
    }
}
