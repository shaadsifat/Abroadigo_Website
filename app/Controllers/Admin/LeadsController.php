<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;

/** Leads (PLAN 10.9): every consultation request from the website, with status, notes, WhatsApp reply and CSV export. */
final class LeadsController extends Controller
{
    public const STATUSES = [
        'new' => ['New', 'pill--red'], 'contacted' => ['Contacted', 'pill--blue'], 'in_progress' => ['In progress', 'pill--info'],
        'applied' => ['Applied', 'pill--info'], 'offer' => ['Offer received', 'pill--green'], 'visa' => ['Visa stage', 'pill--green'],
        'enrolled' => ['Enrolled', 'pill--green'], 'closed' => ['Closed', 'pill--grey'], 'spam' => ['Spam', 'pill--grey'],
    ];
    private const PER = 30;

    private function filters(Request $request): array
    {
        $status = (string) ($request->query['status'] ?? '');
        $q = trim((string) ($request->query['q'] ?? ''));
        $where = ['1'];
        $args = [];
        if ($status !== '' && isset(self::STATUSES[$status])) {
            $where[] = 'l.status = ?';
            $args[] = $status;
        } else {
            $status = '';
            $where[] = "l.status <> 'spam'";
        }
        if ($q !== '') {
            $where[] = '(l.full_name LIKE ? OR l.email LIKE ? OR l.whatsapp_e164 LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($args, $like, $like, $like);
        }
        return [$status, $q, implode(' AND ', $where), $args];
    }

    private const SELECT = 'SELECT l.*, pl.name AS level_name, f.name AS field_name, u.name AS uni_name
                              FROM leads l LEFT JOIN programme_levels pl ON pl.id = l.level_id
                              LEFT JOIN study_fields f ON f.id = l.field_id LEFT JOIN universities u ON u.id = l.university_id';

    public function index(Request $request): Response
    {
        [$status, $q, $w, $args] = $this->filters($request);
        $page = max(1, (int) ($request->query['page'] ?? 1));
        $total = (int) DB::value("SELECT COUNT(*) FROM leads l WHERE $w", $args);
        $rows = DB::all(self::SELECT . " WHERE $w ORDER BY l.created_at DESC, l.id DESC LIMIT " . self::PER . ' OFFSET ' . (($page - 1) * self::PER), $args);
        $counts = array_column(DB::all('SELECT status, COUNT(*) AS n FROM leads GROUP BY status'), 'n', 'status');
        return $this->admin('leads', [
            'rows' => $rows, 'status' => $status, 'q' => $q, 'counts' => $counts, 'statuses' => self::STATUSES,
            'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER)), 'total' => $total,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $lead = DB::one(self::SELECT . ' WHERE l.id = ?', [(int) $id]);
        if (!$lead) {
            return $this->back(admin_url('leads'), 'error', 'That lead no longer exists.');
        }
        $notes = DB::all('SELECT n.*, a.name AS admin_name FROM lead_notes n LEFT JOIN admins a ON a.id = n.admin_id WHERE n.lead_id = ? ORDER BY n.created_at DESC', [(int) $id]);
        $first = explode(' ', trim((string) $lead['full_name']))[0];
        $reply = 'https://wa.me/' . preg_replace('/\D+/', '', (string) $lead['whatsapp_e164']) . '?text=' . rawurlencode("Hi $first, this is Abroadigo Education. Thank you for your enquiry about studying in Malaysia. When is a good time to talk?");
        return $this->admin('lead', ['lead' => $lead, 'notes' => $notes, 'statuses' => self::STATUSES, 'reply' => $reply]);
    }

    public function status(Request $request, string $id): Response
    {
        $s = (string) ($request->post['status'] ?? '');
        if (!isset(self::STATUSES[$s]) || !DB::value('SELECT id FROM leads WHERE id = ?', [(int) $id])) {
            return $this->back(admin_url('leads/' . (int) $id), 'error', 'Choose a valid status.');
        }
        DB::update('leads', ['status' => $s], 'id = ?', [(int) $id]);
        ActivityLog::log('update', 'lead', (int) $id, 'Lead status: ' . self::STATUSES[$s][0]);
        return $this->back(admin_url('leads/' . (int) $id), 'success', 'Status updated to ' . self::STATUSES[$s][0] . '.');
    }

    public function note(Request $request, string $id): Response
    {
        $note = trim((string) ($request->post['note'] ?? ''));
        if ($note === '' || mb_strlen($note) > 2000 || !DB::value('SELECT id FROM leads WHERE id = ?', [(int) $id])) {
            return $this->back(admin_url('leads/' . (int) $id), 'error', 'Write a note (up to 2000 characters).');
        }
        DB::insert('lead_notes', ['lead_id' => (int) $id, 'admin_id' => Auth::id(), 'note' => $note]);
        if (DB::value('SELECT status FROM leads WHERE id = ?', [(int) $id]) === 'new') {
            DB::update('leads', ['status' => 'contacted'], 'id = ?', [(int) $id]);
        }
        return $this->back(admin_url('leads/' . (int) $id), 'success', 'Note added.');
    }

    /** CSV of the current filter (opens in Excel; formulas are neutralised). */
    public function export(Request $request): Response
    {
        [, , $w, $args] = $this->filters($request);
        $rows = DB::all(self::SELECT . " WHERE $w ORDER BY l.created_at DESC", $args);
        $fh = fopen('php://temp', 'w+');
        $safe = static fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : (string) $v;
        fputcsv($fh, ['Date', 'Name', 'WhatsApp', 'Email', 'Level', 'Field', 'Course', 'University', 'Start time', 'Message', 'Status', 'Source page'], ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($fh, array_map($safe, [$r['created_at'], $r['full_name'], $r['whatsapp_e164'], $r['email'], $r['level_name'], $r['field_name'],
                $r['course_text'], $r['uni_name'], $r['intake'], $r['message'], self::STATUSES[$r['status']][0] ?? $r['status'], $r['source_url']]), ',', '"', '');
        }
        rewind($fh);
        $csv = "\xEF\xBB\xBF" . stream_get_contents($fh);
        ActivityLog::log('export', 'lead', null, 'Exported ' . count($rows) . ' leads');
        return (new Response($csv, 200, Response::CACHE_PRIVATE))
            ->header('Content-Type', 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="abroadigo-leads-' . date('Y-m-d') . '.csv"');
    }
}
