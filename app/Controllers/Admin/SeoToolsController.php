<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;

/** SEO Tools (PLAN 10.12): redirects and the "not found" log, plus links to the sitemap and robots.txt. */
final class SeoToolsController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->admin('seo-tools', [
            'redirects' => DB::all('SELECT * FROM redirects ORDER BY created_at DESC, id DESC'),
            'missing' => DB::all('SELECT n.* FROM not_found_log n LEFT JOIN redirects r ON r.from_path = n.path WHERE r.id IS NULL ORDER BY n.hits DESC, n.last_seen DESC LIMIT 100'),
            'tab' => ($request->query['tab'] ?? '') === 'missing' ? 'missing' : 'redirects',
            'prefill' => (string) ($request->query['from'] ?? ''),
        ]);
    }

    public function create(Request $request): Response
    {
        $from = '/' . ltrim(trim((string) ($request->post['from_path'] ?? '')), '/');
        $from = rtrim(strtok($from, '?#') ?: '/', '/') ?: '/';
        $to = trim((string) ($request->post['to_url'] ?? ''));
        $code = (int) ($request->post['code'] ?? 301) === 302 ? 302 : 301;
        $back = admin_url('seo');
        if ($from === '/' || str_starts_with($from, '/' . trim((string) config('app.admin_path', 'admin'), '/'))) {
            return $this->back($back, 'error', 'Choose an old address such as /old-page (not the home page or the admin).');
        }
        if ($to === '' || !preg_match('#^(/|https?://)#i', $to) || $to === $from) {
            return $this->back($back, 'error', 'The new address must start with / (a page on this site) or https://, and be different from the old one.');
        }
        if (DB::value('SELECT id FROM redirects WHERE from_path = ?', [$from])) {
            DB::update('redirects', ['to_url' => mb_substr($to, 0, 255), 'code' => $code, 'is_active' => 1], 'from_path = ?', [$from]);
        } else {
            DB::insert('redirects', ['from_path' => mb_substr($from, 0, 255), 'to_url' => mb_substr($to, 0, 255), 'code' => $code, 'is_active' => 1]);
        }
        DB::query('DELETE FROM not_found_log WHERE path = ?', [$from]);
        ActivityLog::log('create', 'redirect', null, "Redirect $from → $to");
        return $this->back($back, 'success', "Visitors to $from now go to $to.");
    }

    public function toggle(Request $request, string $id): Response
    {
        DB::query('UPDATE redirects SET is_active = 1 - is_active WHERE id = ?', [(int) $id]);
        return $this->back(admin_url('seo'), 'success', 'Redirect updated.');
    }

    public function delete(Request $request, string $id): Response
    {
        $r = DB::one('SELECT from_path FROM redirects WHERE id = ?', [(int) $id]);
        DB::query('DELETE FROM redirects WHERE id = ?', [(int) $id]);
        if ($r) {
            ActivityLog::log('delete', 'redirect', (int) $id, 'Removed redirect ' . $r['from_path']);
        }
        return $this->back(admin_url('seo'), 'success', 'Redirect removed.');
    }

    public function forget(Request $request): Response
    {
        $path = (string) ($request->post['path'] ?? '');
        $path === '*' ? DB::query('DELETE FROM not_found_log') : DB::query('DELETE FROM not_found_log WHERE path = ?', [$path]);
        return $this->back(admin_url('seo?tab=missing'), 'success', $path === '*' ? 'Not found log cleared.' : 'Removed from the list.');
    }
}
