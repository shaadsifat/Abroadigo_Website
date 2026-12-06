<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;

final class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = in_array((int) $request->input('per', 25), [25, 50, 100], true) ? (int) $request->input('per', 25) : 25;
        $page = max(1, (int) $request->input('page', 1));
        $q = mb_substr($request->str('q'), 0, 80);
        $action = $request->str('action');

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(l.summary LIKE ? OR a.name LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        if ($action !== '') {
            $where[] = 'l.action = ?';
            $params[] = $action;
        }
        $sqlWhere = implode(' AND ', $where);

        $total = (int) DB::value("SELECT COUNT(*) FROM activity_log l LEFT JOIN admins a ON a.id = l.admin_id WHERE $sqlWhere", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $rows = DB::all(
            "SELECT l.id, l.action, l.entity_type, l.entity_id, l.summary, l.ip, l.created_at, a.name, a.email
             FROM activity_log l LEFT JOIN admins a ON a.id = l.admin_id
             WHERE $sqlWhere ORDER BY l.id DESC LIMIT $perPage OFFSET $offset",
            $params
        );

        return $this->admin('activity', [
            'rows'    => $rows,
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'per'     => $perPage,
            'q'       => $q,
            'action'  => $action,
            'actions' => array_column(DB::all('SELECT DISTINCT action FROM activity_log ORDER BY action'), 'action'),
        ]);
    }
}
