<?php

declare(strict_types=1);

namespace App\Core;

/** 404 / 403 / 503 responses (real status codes — PLAN 16.2 #6). */
final class ErrorPages
{
    public static function notFound(Request $request): Response
    {
        if ($request->isAjax()) {
            return Response::json(['ok' => false, 'message' => 'Not found'], 404);
        }
        if (self::isAdminPath($request->path)) {
            return Response::html(
                View::render('admin/screens/error', ['code' => 404, 'title' => 'Page not found', 'text' => 'This admin screen does not exist.']),
                404,
                Response::CACHE_PRIVATE
            );
        }
        try { // saved 301s (renamed or retired pages)
            $rd = DB::one('SELECT to_url, code FROM redirects WHERE from_path = ? AND is_active = 1', [rtrim($request->path, '/') ?: '/']);
            if ($rd) {
                DB::query('UPDATE redirects SET hits = hits + 1 WHERE from_path = ?', [rtrim($request->path, '/') ?: '/']);
                return Response::redirect((string) $rd['to_url'], (int) $rd['code'] === 302 ? 302 : 301);
            }
        } catch (\Throwable) {
            // database not ready: fall through to the 404 page
        }
        self::logNotFound($request);
        return Response::html(View::render('site/errors/404', ['code' => 404]), 404, Response::CACHE_PRIVATE);
    }

    public static function forbidden(Request $request): Response
    {
        if ($request->isAjax()) {
            return Response::json(['ok' => false, 'message' => 'You do not have permission for this.'], 403);
        }
        return Response::html(
            View::render('admin/screens/error', [
                'code'  => 403,
                'title' => 'No access',
                'text'  => 'Your role does not allow this screen. Ask a super admin if you need access.',
            ]),
            403,
            Response::CACHE_PRIVATE
        );
    }

    public static function maintenance(): Response
    {
        return Response::html(View::render('site/errors/maintenance', ['code' => 503]), 503, Response::CACHE_PRIVATE)
            ->header('Retry-After', '3600')
            ->header('X-Robots-Tag', 'noindex');
    }

    private static function isAdminPath(string $path): bool
    {
        $admin = '/' . config('app.admin_path', 'admin');
        return $path === $admin || str_starts_with($path, $admin . '/');
    }

    /** Count 404s for Admin → SEO Tools → 404 log (PLAN 16.2 #7). */
    private static function logNotFound(Request $request): void
    {
        try {
            DB::query(
                'INSERT INTO not_found_log (path, hits, last_seen, referrer) VALUES (?, 1, NOW(), ?)
                 ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = NOW(), referrer = VALUES(referrer)',
                [mb_substr($request->path, 0, 255), mb_substr((string) ($request->server['HTTP_REFERER'] ?? ''), 0, 255) ?: null]
            );
        } catch (\Throwable) {
            // database not ready — ignore
        }
    }
}
