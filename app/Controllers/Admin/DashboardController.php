<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\SystemHealth;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $leads = DB::one(
            "SELECT
               SUM(created_at >= CURDATE())                         AS today,
               SUM(created_at >= NOW() - INTERVAL 7 DAY)            AS week,
               SUM(created_at >= NOW() - INTERVAL 30 DAY)           AS month,
               SUM(status = 'new')                                  AS fresh
             FROM leads WHERE status <> 'spam'"
        ) ?? [];

        $counts = [
            'universities' => (int) DB::value("SELECT COUNT(*) FROM universities WHERE status = 'published'"),
            'notices'      => (int) DB::value("SELECT COUNT(*) FROM notices WHERE status = 'published' AND (expires_at IS NULL OR expires_at > NOW())"),
            'posts'        => (int) DB::value("SELECT COUNT(*) FROM posts WHERE status = 'published'"),
            'media'        => (int) DB::value('SELECT COUNT(*) FROM media'),
        ];

        $activity = DB::all(
            'SELECT l.action, l.entity_type, l.summary, l.created_at, a.name
             FROM activity_log l LEFT JOIN admins a ON a.id = l.admin_id
             ORDER BY l.id DESC LIMIT 6'
        );

        return $this->admin('dashboard', [
            'user'     => Auth::user(),
            'leads'    => array_map('intval', $leads),
            'counts'   => $counts,
            'activity' => $activity,
            'warnings' => Auth::hasRole('super_admin') ? SystemHealth::warnings() : [],
            'build'    => self::buildProgress(),
        ]);
    }

    /** Build-phase progress card shown while the site is being built (PLAN 23). */
    private static function buildProgress(): array
    {
        return [
            1 => 'Foundation', 2 => 'Design system & public layout', 3 => 'Media & image pipeline',
            4 => 'Field system & section builder', 5 => 'Home page, slider & popup', 6 => 'Universities, levels, fields',
            7 => 'Process page & services', 8 => 'Blog & notices', 9 => 'Forms, leads & WhatsApp',
            10 => 'Remaining pages', 11 => 'Menus, tracking & icons', 12 => 'SEO & performance', 13 => 'Content, docs & QA',
        ];
    }
}
