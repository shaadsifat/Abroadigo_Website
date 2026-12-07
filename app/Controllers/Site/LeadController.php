<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\DB;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\FormToken;
use App\Services\LeadService;

/** Public lead forms (PLAN 8): one endpoint for the quick inquiry and the full consultation form. */
final class LeadController extends Controller
{
    public function submit(Request $request): Response
    {
        $type = ($request->post['form_type'] ?? '') === 'full' ? 'full' : 'quick';
        $ajax = $request->isAjax();
        $fail = function (array $errors, string $message, int $status = 422) use ($ajax, $request): Response {
            if ($ajax) {
                return Response::json(['ok' => false, 'message' => $message, 'errors' => (object) $errors], $status);
            }
            return Response::html(View::render('site/pages/form-error', [
                'title' => 'Please check the form', 'errors' => $errors ?: ['form' => $message],
                'back' => self::sameOrigin((string) ($request->server['HTTP_REFERER'] ?? '')) ?: '/', 'robots' => 'noindex, nofollow', 'noPopup' => true,
            ]), $status, Response::CACHE_PRIVATE);
        };

        // Cross-site posts are refused (stands in for a session CSRF token on cached pages).
        $origin = (string) ($request->server['HTTP_ORIGIN'] ?? $request->server['HTTP_REFERER'] ?? '');
        if ($origin !== '' && self::sameOrigin($origin) === null) {
            return $fail([], 'This form can only be sent from our website.', 403);
        }
        // Honeypot: pretend success so bots learn nothing.
        if (trim((string) ($request->post['website'] ?? '')) !== '') {
            return $ajax ? Response::json(['ok' => true, 'redirect' => '/thank-you']) : Response::redirect('/thank-you', 303);
        }
        $tokenProblem = FormToken::check((string) ($request->post['_ts'] ?? ''));
        if ($tokenProblem === 'fast') {
            return $fail([], 'That was quick! Please wait a moment and send the form again.', 429);
        }
        if ($tokenProblem !== null) {
            return $fail([], 'This form has expired. Please reload the page and try again.', 403);
        }
        [$data, $errors] = LeadService::validate($request->post, $type);
        if ($errors) {
            return $fail($errors, 'Please check the highlighted fields.');
        }
        if (!RateLimiter::hit('lead:' . $request->ip(), 5, 3600)) {
            return $fail([], 'You have sent several requests already. Please message us on WhatsApp instead.', 429);
        }
        $utm = json_decode((string) ($request->post['utm'] ?? ''), true);
        LeadService::save($data, [
            'source' => self::sameOrigin(trim((string) ($request->post['source_url'] ?? '')) ?: (string) ($request->server['HTTP_REFERER'] ?? '')) ?? '',
            'utm' => is_array($utm) ? $utm : [], 'ip' => $request->ip(), 'ua' => $request->userAgent(),
        ]);
        $wa = LeadService::waText($data);
        if ($ajax) {
            // With JS the form stays on the page: inline success + "Continue on WhatsApp" (forms without a
            // success panel follow 'redirect' to /thank-you instead).
            Session::set('lead_wa', $wa);
            Session::set('lead_name', $data['full_name']);
            return Response::json(['ok' => true, 'wa' => wa_link($wa), 'name' => $data['full_name'], 'redirect' => '/thank-you']);
        }
        Session::set('lead_wa', $wa);
        Session::set('lead_name', $data['full_name']);
        return $ajax ? Response::json(['ok' => true, 'redirect' => '/thank-you']) : Response::redirect('/thank-you', 303);
    }

    /** Fresh signed timestamp for forms on cached pages (fetched on first focus). */
    public function token(Request $request): Response
    {
        return Response::json(['ts' => FormToken::make()]);
    }

    /** Slider click counter (sendBeacon). */
    public function slideClick(Request $request): Response
    {
        $id = (int) ($request->post['id'] ?? 0);
        if ($id > 0 && RateLimiter::hit('slide:' . $request->ip(), 30, 600)) {
            DB::query('UPDATE hero_slides SET clicks = clicks + 1 WHERE id = ?', [$id]);
        }
        return new Response('', 204);
    }

    /** Returns the path part of a same-origin URL, or null. */
    private static function sameOrigin(string $url): ?string
    {
        if (preg_match('#^/(?!/)#', $url)) {
            return mb_substr($url, 0, 255); // already a local path
        }
        $host = parse_url($url, PHP_URL_HOST);
        $self = parse_url((string) config('app.url'), PHP_URL_HOST);
        $req = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $req = preg_replace('/:\d+$/', '', $req);
        if (!$host || (strcasecmp($host, (string) $self) !== 0 && strcasecmp($host, (string) $req) !== 0)) {
            return null;
        }
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '/');
        $q = parse_url($url, PHP_URL_QUERY);
        return $path . ($q ? '?' . $q : '');
    }
}
