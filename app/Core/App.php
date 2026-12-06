<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\InstallController;

/** Request lifecycle: install gate → session → maintenance → router. */
final class App
{
    public static function installed(): bool
    {
        return is_file(storage_path('installed.lock'));
    }

    public static function handle(Request $request): Response
    {
        // 1. Not installed yet → browser installer only.
        if (!self::installed()) {
            Session::start($request->isSecure());
            $installer = new InstallController();
            return $request->method === 'POST' && $request->path === '/install'
                ? $installer->store($request)
                : ($request->path === '/install' ? $installer->show($request) : Response::redirect('/install'));
        }
        if ($request->path === '/install') {
            return ErrorPages::notFound($request);
        }

        $isAdmin = self::isAdminPath($request->path);

        // 2. Sessions only where needed, so public pages stay cookie-free and cacheable.
        $sessionCookie = isset($request->cookies[(string) config('session.name', 'abroadigo_sess')]);
        if ($isAdmin || ($request->method === 'POST' && !str_starts_with($request->path, '/api/')) || $sessionCookie) {
            Session::start($request->isSecure());
        }

        // 3. Maintenance mode: visitors get 503, signed-in admins still see the site.
        if (!$isAdmin && setting('maintenance.enabled', false) && !Auth::check()) {
            return ErrorPages::maintenance();
        }

        // 4. Trailing-slash normalisation (PLAN 16.2 #1: no trailing slash).
        $uriPath = (string) parse_url((string) ($request->server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        if ($request->method === 'GET' && $uriPath !== '/' && str_ends_with($uriPath, '/')) {
            $qs = (string) ($request->server['QUERY_STRING'] ?? '');
            return Response::redirect(rtrim($uriPath, '/') . ($qs !== '' ? '?' . $qs : ''), 301);
        }

        $router = new Router();
        (require base_path('app/config/routes.php'))($router);
        $response = $router->dispatch($request);

        if ($isAdmin) {
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }
        return $response;
    }

    public static function isAdminPath(string $path): bool
    {
        $admin = '/' . config('app.admin_path', 'admin');
        return $path === $admin || str_starts_with($path, $admin . '/');
    }
}
