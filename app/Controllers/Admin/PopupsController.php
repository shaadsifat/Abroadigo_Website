<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ImageService;
use App\Services\PopupService;
use App\Services\Sections;

/** Admin → Popups (PLAN 19.2): list with stats, edit form, preview over the live home page. */
final class PopupsController extends Controller
{
    public function index(Request $request): Response
    {
        $rows = array_map(static function (array $p): array {
            $p['thumb'] = self::thumb((int) $p['media_id']);
            $p['state'] = self::state($p);
            $p['ctr'] = $p['impressions'] > 0 ? round($p['clicks'] / $p['impressions'] * 100, 1) : null;
            return $p;
        }, PopupService::all());
        return $this->admin('popups', ['popups' => $rows, 'excluded' => PopupService::excluded()]);
    }

    public function edit(Request $request, string $id = 'new'): Response
    {
        $p = $id === 'new' ? null : PopupService::find((int) $id);
        if ($id !== 'new' && !$p) {
            return $this->back(admin_url('popups'), 'error', 'That popup no longer exists.');
        }
        $p ??= [
            'id' => 0, 'name' => '', 'media_id' => null, 'alt_text' => '', 'link' => null, 'target_mode' => 'all', 'target_pages' => '[]',
            'device' => 'all', 'trigger_type' => 'delay', 'trigger_value' => 6, 'frequency' => 'days', 'frequency_days' => 3,
            'starts_at' => null, 'ends_at' => null, 'priority' => 0, 'is_active' => 0, 'impressions' => 0, 'clicks' => 0, 'dismissals' => 0,
        ];
        $p['link'] = $p['link'] ? (json_decode((string) $p['link'], true) ?: Sections::emptyLink()) : Sections::emptyLink();
        $p['target_pages'] = json_decode((string) $p['target_pages'], true) ?: [];
        $pages = DB::all("SELECT slug, title FROM pages WHERE status = 'published' ORDER BY slug = '' DESC, title");
        return $this->admin('popup-edit', [
            'p' => $p, 'pages' => $pages, 'links' => Sections::linkTargets(), 'thumb' => $p['media_id'] ? self::thumb((int) $p['media_id']) : null,
            'excluded' => PopupService::excluded(),
        ]);
    }

    public function save(Request $request): Response
    {
        $in = $request->post;
        $id = (int) ($in['id'] ?? 0);
        $old = $id ? PopupService::find($id) : null;
        if ($id && !$old) {
            return Response::json(['ok' => false, 'message' => 'This popup no longer exists.'], 404);
        }
        $err = [];
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
        if ($name === '') { $err['name'] = 'Give the popup a name (only admins see it).'; }
        elseif (mb_strlen($name) > 80) { $err['name'] = 'Keep the name under 80 characters.'; }
        $media = (int) ($in['media_id'] ?? 0);
        if (!$media || !DB::value("SELECT 1 FROM media_variants WHERE media_id = ? AND crop_key = 'popup_1x1' LIMIT 1", [$media])) {
            $err['media_id'] = $media ? 'Crop the image to a square — click “Change image” and save the crop.' : 'Choose the square popup image.';
        }
        $alt = trim(preg_replace('/\s+/u', ' ', (string) ($in['alt_text'] ?? '')));
        if ($alt === '') { $err['alt_text'] = 'Describe the image and any words written in it.'; }
        elseif (mb_strlen($alt) > 160) { $err['alt_text'] = 'Keep the alt text under 160 characters.'; }
        [$link, $linkErr] = Sections::validLink(json_decode((string) ($in['link'] ?? ''), true));
        if ($linkErr) { $err['link'] = $linkErr; }
        $mode = in_array($in['target_mode'] ?? '', ['all', 'home', 'include', 'exclude'], true) ? $in['target_mode'] : 'all';
        $pages = array_values(array_unique(array_filter(array_map(static fn ($s) => '/' . trim((string) $s, '/'), (array) ($in['target_pages'] ?? [])),
            static fn ($s) => (bool) preg_match('#^/[a-z0-9/\-]*$#', $s))));
        if ($mode === 'include' && !$pages) { $err['target_pages'] = 'Tick at least one page.'; }
        $trigger = in_array($in['trigger_type'] ?? '', ['delay', 'scroll', 'exit'], true) ? $in['trigger_type'] : 'delay';
        $tv = (int) ($in['trigger_value'] ?? 6);
        if ($trigger === 'delay' && ($tv < 1 || $tv > 120)) { $err['trigger_value'] = 'Use 1–120 seconds.'; }
        if ($trigger === 'scroll' && ($tv < 5 || $tv > 95)) { $err['trigger_value'] = 'Use 5–95 %.'; }
        $freq = in_array($in['frequency'] ?? '', ['always', 'session', 'days', 'once'], true) ? $in['frequency'] : 'days';
        $days = (int) ($in['frequency_days'] ?? 3);
        if ($freq === 'days' && ($days < 1 || $days > 365)) { $err['frequency_days'] = 'Use 1–365 days.'; }
        $starts = self::date($in['starts_at'] ?? '');
        $ends = self::date($in['ends_at'] ?? '');
        if ($starts === false) { $err['starts_at'] = 'Use a valid date and time.'; }
        if ($ends === false) { $err['ends_at'] = 'Use a valid date and time.'; }
        if (is_string($starts) && is_string($ends) && $ends <= $starts) { $err['ends_at'] = 'The end must be after the start.'; }
        if ($err) {
            return Response::json(['ok' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $err], 422);
        }
        $data = [
            'name' => $name, 'media_id' => $media, 'alt_text' => $alt,
            'link' => $link['type'] === 'none' ? null : json_encode($link, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'target_mode' => $mode, 'target_pages' => json_encode($pages, JSON_UNESCAPED_SLASHES),
            'device' => in_array($in['device'] ?? '', ['all', 'mobile', 'desktop'], true) ? $in['device'] : 'all',
            'trigger_type' => $trigger, 'trigger_value' => $trigger === 'exit' ? 0 : $tv,
            'frequency' => $freq, 'frequency_days' => max(1, $days),
            'starts_at' => $starts ?: null, 'ends_at' => $ends ?: null,
            'priority' => max(-999, min(999, (int) ($in['priority'] ?? 0))), 'is_active' => !empty($in['is_active']) ? 1 : 0,
        ];
        DB::transaction(static function () use (&$id, $data): void {
            if ($id) {
                DB::update('popups', $data, 'id = ?', [$id]);
            } else {
                $id = DB::insert('popups', $data);
            }
            DB::query("DELETE FROM media_usage WHERE entity_type = 'popup' AND entity_id = ?", [$id]);
            DB::insert('media_usage', ['media_id' => $data['media_id'], 'entity_type' => 'popup', 'entity_id' => $id, 'field_key' => 'image']);
        });
        ActivityLog::log($old ? 'update' : 'create', 'popup', $id, ($old ? 'Updated' : 'Created') . " popup “{$name}”");
        Session::flash('success', $old ? 'Popup saved.' : 'Popup created.' . ($data['is_active'] ? '' : ' It is switched off until you activate it.'));
        return Response::json(['ok' => true, 'id' => $id, 'redirect' => admin_url('popups/' . $id)]);
    }

    public function toggle(Request $request, string $id): Response
    {
        $p = PopupService::find((int) $id);
        if (!$p) {
            return Response::json(['ok' => false, 'message' => 'Popup not found.'], 404);
        }
        $on = !empty($request->post['on']) ? 1 : 0;
        DB::update('popups', ['is_active' => $on], 'id = ?', [(int) $id]);
        ActivityLog::log('update', 'popup', (int) $id, ($on ? 'Activated' : 'Deactivated') . " popup “{$p['name']}”");
        return Response::json(['ok' => true, 'message' => $on ? '“' . $p['name'] . '” is on.' : '“' . $p['name'] . '” is off.']);
    }

    public function delete(Request $request, string $id): Response
    {
        $p = PopupService::find((int) $id);
        if ($p) {
            DB::transaction(static function () use ($id): void {
                DB::query("DELETE FROM media_usage WHERE entity_type = 'popup' AND entity_id = ?", [(int) $id]);
                DB::query('DELETE FROM popups WHERE id = ?', [(int) $id]);
            });
            ActivityLog::log('delete', 'popup', (int) $id, "Deleted popup “{$p['name']}”");
        }
        return $this->back(admin_url('popups'), 'success', 'Popup deleted. Its image stays in the Media Library.');
    }

    public static function state(array $p): string
    {
        $now = date('Y-m-d H:i:s');
        return match (true) {
            !$p['is_active'] => 'off',
            $p['starts_at'] !== null && $p['starts_at'] > $now => 'scheduled',
            $p['ends_at'] !== null && $p['ends_at'] <= $now => 'ended',
            default => 'live',
        };
    }

    private static function thumb(int $mediaId): ?string
    {
        $pic = ImageService::picture($mediaId, 'popup_1x1');
        return $pic ? $pic['base'] . '-' . $pic['widths'][0] . '.' . end($pic['formats']) : null;
    }

    private static function date(mixed $v): string|false|null
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d\TH:i', $v) ?: \DateTime::createFromFormat('Y-m-d H:i', $v);
        return $d ? $d->format('Y-m-d H:i:00') : false;
    }
}
