<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Services\ImageService;
use App\Services\Sections;
use App\Services\SliderService;

/** Admin → Home Slider (PLAN 19.1): slide row, drawer editor, settings, live preview. */
final class SliderController extends Controller
{
    public function index(Request $request): Response
    {
        $slides = array_map(static function (array $s): array {
            $s['link'] = $s['link'] ? (json_decode((string) $s['link'], true) ?: Sections::emptyLink()) : Sections::emptyLink();
            $s['state'] = self::state($s);
            $s['thumb'] = self::thumb((int) $s['desktop_media_id'], 'hero_slide');
            $s['mthumb'] = $s['mobile_media_id'] ? self::thumb((int) $s['mobile_media_id'], 'hero_slide_mobile') : null;
            $s['small'] = self::smallSource((int) $s['desktop_media_id']);
            return $s;
        }, SliderService::all());
        return $this->admin('slider', [
            'slides' => $slides, 'settings' => SliderService::settings(), 'links' => Sections::linkTargets(),
            'max' => SliderService::MAX_SLIDES,
        ]);
    }

    public function save(Request $request): Response
    {
        $p = $request->post;
        $id = (int) ($p['id'] ?? 0);
        $row = $id ? DB::one('SELECT * FROM hero_slides WHERE id = ?', [$id]) : null;
        if ($id && !$row) {
            return Response::json(['ok' => false, 'message' => 'This slide no longer exists. Reload the page.'], 404);
        }
        if (!$id && (int) DB::value('SELECT COUNT(*) FROM hero_slides') >= SliderService::MAX_SLIDES) {
            return Response::json(['ok' => false, 'message' => 'The slider holds up to ' . SliderService::MAX_SLIDES . ' slides. Delete one first.'], 422);
        }
        $err = [];
        $desk = (int) ($p['desktop_media_id'] ?? 0);
        if (!$desk || !DB::value('SELECT id FROM media WHERE id = ?', [$desk])) {
            $err['desktop_media_id'] = 'Choose the desktop banner image.';
        } elseif (!ImageService::picture($desk, 'hero_slide') || !DB::value("SELECT 1 FROM media_variants WHERE media_id = ? AND crop_key = 'hero_slide' LIMIT 1", [$desk])) {
            $err['desktop_media_id'] = 'Crop the image for the slider (8:3) — click “Change image” and save the crop.';
        }
        $mob = (int) ($p['mobile_media_id'] ?? 0) ?: null;
        if ($mob && !DB::value("SELECT 1 FROM media_variants WHERE media_id = ? AND crop_key = 'hero_slide_mobile' LIMIT 1", [$mob])) {
            $err['mobile_media_id'] = 'Crop the mobile image (4:5) — click “Change image” and save the crop.';
        }
        $alt = trim(preg_replace('/\s+/u', ' ', (string) ($p['alt_text'] ?? '')));
        if ($alt === '') {
            $err['alt_text'] = 'Describe the image and any words written in the banner.';
        } elseif (mb_strlen($alt) > 160) {
            $err['alt_text'] = 'Keep the alt text under 160 characters.';
        }
        [$link, $linkErr] = Sections::validLink(json_decode((string) ($p['link'] ?? ''), true));
        if ($linkErr) {
            $err['link'] = $linkErr;
        }
        $starts = self::date($p['starts_at'] ?? '');
        $ends = self::date($p['ends_at'] ?? '');
        if ($starts === false) { $err['starts_at'] = 'Use a valid date and time.'; }
        if ($ends === false) { $err['ends_at'] = 'Use a valid date and time.'; }
        if (is_string($starts) && is_string($ends) && $ends <= $starts) {
            $err['ends_at'] = 'The end must be after the start.';
        }
        if ($err) {
            return Response::json(['ok' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $err], 422);
        }
        $data = [
            'desktop_media_id' => $desk, 'mobile_media_id' => $mob, 'alt_text' => $alt,
            'link' => $link['type'] === 'none' ? null : json_encode($link, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'starts_at' => $starts ?: null, 'ends_at' => $ends ?: null, 'is_visible' => !empty($p['is_visible']) ? 1 : 0,
        ];
        DB::transaction(static function () use (&$id, $data): void {
            if ($id) {
                DB::update('hero_slides', $data, 'id = ?', [$id]);
            } else {
                $data['sort_order'] = (int) DB::value('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM hero_slides');
                $id = DB::insert('hero_slides', $data);
            }
            DB::query("DELETE FROM media_usage WHERE entity_type = 'slide' AND entity_id = ?", [$id]);
            DB::insert('media_usage', ['media_id' => $data['desktop_media_id'], 'entity_type' => 'slide', 'entity_id' => $id, 'field_key' => 'desktop']);
            if ($data['mobile_media_id']) {
                DB::insert('media_usage', ['media_id' => $data['mobile_media_id'], 'entity_type' => 'slide', 'entity_id' => $id, 'field_key' => 'mobile']);
            }
        });
        // Keep the image's own alt text in step when it has none yet.
        DB::query("UPDATE media SET alt_text = ? WHERE id = ? AND (alt_text IS NULL OR alt_text = '')", [$alt, $desk]);
        ActivityLog::log($row ? 'update' : 'create', 'slide', $id, ($row ? 'Updated' : 'Added') . ' home slide “' . mb_strimwidth($alt, 0, 60, '…') . '”');
        \App\Core\Session::flash('success', $row ? 'Slide saved.' : 'Slide added.');
        return Response::json(['ok' => true, 'id' => $id]);
    }

    public function delete(Request $request, string $id): Response
    {
        $row = DB::one('SELECT * FROM hero_slides WHERE id = ?', [(int) $id]);
        if ($row) {
            DB::transaction(static function () use ($id): void {
                DB::query("DELETE FROM media_usage WHERE entity_type = 'slide' AND entity_id = ?", [(int) $id]);
                DB::query('DELETE FROM hero_slides WHERE id = ?', [(int) $id]);
            });
            ActivityLog::log('delete', 'slide', (int) $id, 'Deleted home slide “' . mb_strimwidth($row['alt_text'], 0, 60, '…') . '”');
        }
        \App\Core\Session::flash('success', 'Slide deleted. Its images stay in the Media Library.');
        return Response::json(['ok' => true]);
    }

    public function reorder(Request $request): Response
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($request->post['ids'] ?? []))));
        DB::transaction(static function () use ($ids): void {
            foreach ($ids as $i => $sid) {
                DB::query('UPDATE hero_slides SET sort_order = ? WHERE id = ?', [$i, $sid]);
            }
        });
        ActivityLog::log('reorder', 'slide', null, 'Reordered home slides');
        return Response::json(['ok' => true]);
    }

    public function settings(Request $request): Response
    {
        $p = $request->post;
        Settings::save([
            'slider.autoplay' => !empty($p['autoplay']),
            'slider.interval' => (string) max(3, min(10, (int) ($p['interval'] ?? 5))),
            'slider.transition' => ($p['transition'] ?? '') === 'fade' ? 'fade' : 'slide',
            'slider.arrows' => !empty($p['arrows']),
            'slider.dots' => !empty($p['dots']),
        ]);
        ActivityLog::log('update', 'settings', null, 'Updated slider settings');
        return $this->back(admin_url('slider'), 'success', 'Slider settings saved.');
    }

    /** live | scheduled | ended | hidden */
    public static function state(array $s): string
    {
        $now = date('Y-m-d H:i:s');
        return match (true) {
            !$s['is_visible'] => 'hidden',
            $s['starts_at'] !== null && $s['starts_at'] > $now => 'scheduled',
            $s['ends_at'] !== null && $s['ends_at'] <= $now => 'ended',
            default => 'live',
        };
    }

    private static function thumb(int $mediaId, string $slot): ?string
    {
        $pic = ImageService::picture($mediaId, $slot);
        if (!$pic) {
            return null;
        }
        $w = $pic['widths'][0];
        foreach ($pic['widths'] as $x) {
            if ($x >= 640) { $w = $x; break; }
            $w = $x;
        }
        return $pic['base'] . '-' . $w . '.' . end($pic['formats']);
    }

    /** True when the original is smaller than the slot's minimum (placeholder / low-res upload). */
    private static function smallSource(int $mediaId): bool
    {
        $m = DB::one('SELECT width, height FROM media WHERE id = ?', [$mediaId]);
        $min = ImageService::slot('hero_slide')['min'];
        return $m && ((int) $m['width'] < $min[0] || (int) $m['height'] * 8 / 3 < $min[0] && (int) $m['height'] < $min[1]);
    }

    /** '' → null (no date), invalid → false, else 'Y-m-d H:i:s'. */
    private static function date(mixed $v): string|false|null
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d\TH:i', $v) ?: \DateTime::createFromFormat('Y-m-d H:i:s', $v) ?: \DateTime::createFromFormat('Y-m-d H:i', $v);
        return $d ? $d->format('Y-m-d H:i:00') : false;
    }
}
