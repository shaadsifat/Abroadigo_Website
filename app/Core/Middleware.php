<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Route middleware. Returns a Response to stop the request, or null to continue.
 *  - csrf          : every POST must carry a valid token
 *  - auth          : must be logged in to the admin
 *  - guest         : must NOT be logged in (login screens)
 *  - role:a,b      : must have one of the roles
 */
final class Middleware
{
    public static function run(array $names, Request $request): ?Response
    {
        foreach ($names as $name) {
            [$name, $arg] = array_pad(explode(':', $name, 2), 2, null);
            $result = match ($name) {
                'csrf'  => self::csrf($request),
                'auth'  => self::auth($request),
                'guest' => Auth::check() ? Response::redirect(admin_url()) : null,
                'role'  => self::role($request, explode(',', (string) $arg)),
                default => throw new \LogicException("Unknown middleware: $name"),
            };
            if ($result !== null) {
                return $result;
            }
        }
        return null;
    }

    private static function csrf(Request $request): ?Response
    {
        if ($request->method !== 'POST' || Csrf::verify($request)) {
            return null;
        }
        if ($request->isAjax()) {
            return Response::json(['ok' => false, 'message' => 'Your session expired. Please reload the page.'], 419);
        }
        Session::flash('error', 'Your session expired. Please try again.');
        return Response::redirect($request->server['HTTP_REFERER'] ?? admin_url());
    }

    private static function auth(Request $request): ?Response
    {
        if (Auth::check()) {
            return null;
        }
        if ($request->isAjax()) {
            return Response::json(['ok' => false, 'message' => 'Please sign in again.'], 401);
        }
        Session::set('_intended', $request->path);
        return Response::redirect(admin_url('login'));
    }

    private static function role(Request $request, array $roles): ?Response
    {
        if (Auth::hasRole(...$roles)) {
            return null;
        }
        return ErrorPages::forbidden($request);
    }
}
