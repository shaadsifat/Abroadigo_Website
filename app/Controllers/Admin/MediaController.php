<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\ImageException;
use App\Services\ImageService as IS;

/** Media Library (PLAN 13) + JSON endpoints used by the picker and crop modals. */
final class MediaController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->admin('media', [
            'folders' => IS::FOLDERS,
            'slots' => IS::slots(),
            'counts' => [
                'all' => (int) DB::value('SELECT COUNT(*) FROM media'),
                'unused' => (int) DB::value('SELECT COUNT(*) FROM media m WHERE NOT EXISTS (SELECT 1 FROM media_usage u WHERE u.media_id = m.id)'),
                'noalt' => (int) DB::value("SELECT COUNT(*) FROM media WHERE alt_text IS NULL OR alt_text = ''"),
            ],
        ]);
    }

    /** GET list?q=&folder=&filter=unused|used|noalt|lowres&slot=&page= */
    public function list(Request $request): Response
    {
        $where = ['1 = 1'];
        $args = [];
        if (($q = $request->str('q')) !== '') {
            $where[] = '(m.original_name LIKE ? OR m.alt_text LIKE ? OR m.title LIKE ?)';
            array_push($args, "%$q%", "%$q%", "%$q%");
        }
        if (in_array($folder = $request->str('folder'), IS::FOLDERS, true)) {
            $where[] = 'm.folder = ?';
            $args[] = $folder;
        }
        $used = 'EXISTS (SELECT 1 FROM media_usage u WHERE u.media_id = m.id)';
        match ($request->str('filter')) {
            'unused' => $where[] = "NOT $used",
            'used'   => $where[] = $used,
            'noalt'  => $where[] = "(m.alt_text IS NULL OR m.alt_text = '')",
            'lowres' => $where[] = 'm.is_low_res = 1',
            default  => null,
        };
        $per = 40;
        $page = max(1, (int) $request->input('page', 1));
        $total = (int) DB::value('SELECT COUNT(*) FROM media m WHERE ' . implode(' AND ', $where), $args);
        $rows = DB::all(
            "SELECT m.*, $used AS is_used FROM media m WHERE " . implode(' AND ', $where) . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per),
            $args
        );
        $slot = $request->str('slot');
        $slot = isset(IS::slots()[$slot]) ? IS::slot($slot) : null;
        return Response::json([
            'items' => array_map(fn ($m) => $this->card($m, $slot), $rows),
            'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $per)),
        ]);
    }

    public function upload(Request $request): Response
    {
        @set_time_limit(120);
        $f = $request->files['file'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $msg = match ($f['error'] ?? UPLOAD_ERR_NO_FILE) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'This file is larger than the server allows (' . ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
                default => 'No file was received.',
            };
            return Response::json(['ok' => false, 'error' => $msg], 422);
        }
        try {
            $slotId = $request->str('slot');
            $slot = isset(IS::slots()[$slotId]) ? IS::slot($slotId) : null;
            $m = IS::ingest($f['tmp_name'], (string) $f['name'], $request->str('folder') ?: null, Auth::id(), $slot);
            if (empty($m['duplicate'])) {
                ActivityLog::log('media.upload', 'media', (int) $m['id'], 'Uploaded ' . $m['original_name']);
            }
            return Response::json(['ok' => true, 'duplicate' => !empty($m['duplicate']), 'item' => $this->card($m, $slot)]);
        } catch (ImageException $e) {
            return Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $m = IS::find((int) $id);
        } catch (ImageException $e) {
            return Response::json(['ok' => false, 'error' => $e->getMessage()], 404);
        }
        $variants = DB::all('SELECT crop_key, format, width, height, bytes, path FROM media_variants WHERE media_id = ? ORDER BY crop_key, width, format', [$m['id']]);
        $best = null;
        foreach ($variants as $v) {
            if ($v['format'] === 'avif' && ($best === null || $v['width'] > $best['width'])) {
                $best = $v;
            }
        }
        $crops = [];
        foreach ($variants as $v) {
            $crops[$v['crop_key']][] = $v + ['size' => IS::humanBytes((int) $v['bytes'])];
        }
        return Response::json(['ok' => true, 'item' => $this->card($m) + [
            'title' => $m['title'], 'caption' => $m['caption'], 'credit' => $m['credit'],
            'original_mime' => $m['original_mime'], 'original_size' => IS::humanBytes((int) $m['original_bytes']),
            'saving' => $best ? sprintf('Original %s %s → %s AVIF at %dw', IS::humanBytes((int) $m['original_bytes']), strtoupper(explode('/', $m['original_mime'])[1]), IS::humanBytes((int) $best['bytes']), $best['width']) : null,
            'crops' => $crops,
            'usage' => array_map(static fn ($u) => $u + ['label' => self::usageLabel($u)], IS::usage((int) $m['id'])),
            'created' => date('j M Y, H:i', strtotime((string) $m['created_at'])),
        ]]);
    }

    public function update(Request $request, string $id): Response
    {
        $m = IS::find((int) $id);
        $alt = mb_substr($request->str('alt_text'), 0, 160);
        $data = [
            'alt_text' => $alt,
            'title' => mb_substr($request->str('title'), 0, 120) ?: null,
            'caption' => mb_substr($request->str('caption'), 0, 255) ?: null,
            'credit' => mb_substr($request->str('credit'), 0, 160) ?: null,
            'folder' => in_array($request->str('folder'), IS::FOLDERS, true) ? $request->str('folder') : $m['folder'],
        ];
        if ($request->input('focal_x') !== null) {
            $data['focal_x'] = max(0, min(1, (float) $request->input('focal_x')));
            $data['focal_y'] = max(0, min(1, (float) $request->input('focal_y')));
        }
        DB::update('media', $data, 'id = ?', [$m['id']]);
        ActivityLog::log('media.update', 'media', (int) $m['id'], 'Edited details of ' . $m['original_name']);
        return Response::json(['ok' => true, 'item' => $this->card(IS::find((int) $id))]);
    }

    /** POST crop: slot, box (JSON fractions), mobile_box, focal_x/y, alt_text, decorative */
    public function crop(Request $request, string $id): Response
    {
        @set_time_limit(180);
        $slotId = $request->str('slot');
        if (!isset(IS::slots()[$slotId])) {
            return Response::json(['ok' => false, 'error' => 'Unknown image slot.'], 422);
        }
        $alt = trim($request->str('alt_text'));
        $decorative = (bool) $request->input('decorative');
        if ($alt === '' && !$decorative) {
            return Response::json(['ok' => false, 'error' => 'Please describe the image (alt text) or tick “Decorative”.'], 422);
        }
        $box = json_decode($request->str('box'), true) ?: null;
        $mobile = json_decode($request->str('mobile_box'), true) ?: null;
        $focal = $request->input('focal_x') !== null ? [(float) $request->input('focal_x'), (float) $request->input('focal_y')] : null;
        try {
            if ($alt !== '') {
                DB::update('media', ['alt_text' => mb_substr($alt, 0, 160)], 'id = ?', [(int) $id]);
            }
            $pic = IS::crop((int) $id, $slotId, $box, $mobile, $focal);
            ActivityLog::log('media.crop', 'media', (int) $id, 'Cropped for ' . IS::slot($slotId)['label']);
            return Response::json(['ok' => true, 'media_id' => (int) $id, 'slot' => $slotId, 'decorative' => $decorative,
                'preview' => $pic['base'] . '-' . $pic['widths'][(int) floor((count($pic['widths']) - 1) / 2)] . '.' . end($pic['formats']),
                'item' => $this->card(IS::find((int) $id))]);
        } catch (ImageException $e) {
            return Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function replace(Request $request, string $id): Response
    {
        @set_time_limit(300);
        $f = $request->files['file'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return Response::json(['ok' => false, 'error' => 'No file was received.'], 422);
        }
        try {
            $m = IS::replace((int) $id, $f['tmp_name'], (string) $f['name']);
            ActivityLog::log('media.replace', 'media', (int) $id, 'Replaced file with ' . $m['original_name']);
            return Response::json(['ok' => true, 'item' => $this->card($m)]);
        } catch (ImageException $e) {
            return Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function delete(Request $request, string $id): Response
    {
        try {
            $m = IS::find((int) $id);
            IS::delete((int) $id);
            ActivityLog::log('media.delete', 'media', (int) $id, 'Deleted ' . $m['original_name']);
            return Response::json(['ok' => true]);
        } catch (ImageException $e) {
            return Response::json(['ok' => false, 'error' => $e->getMessage()], 409);
        }
    }

    public function download(Request $request, string $id): Response
    {
        $m = IS::find((int) $id);
        $path = storage_path($m['original_path']);
        if (!is_file($path)) {
            return Response::html('Original file missing.', 404, Response::CACHE_PRIVATE);
        }
        return (new Response((string) file_get_contents($path), 200, Response::CACHE_PRIVATE))
            ->header('Content-Type', $m['original_mime'])
            ->header('Content-Disposition', 'attachment; filename="' . str_replace('"', '', $m['original_name']) . '"');
    }

    /** POST regenerate?after=ID — processes 10 images per request (PLAN 12.4 step 7). */
    public function regenerate(Request $request): Response
    {
        @set_time_limit(300);
        $after = (int) $request->input('after', 0);
        $ids = array_map('intval', array_column(DB::all('SELECT id FROM media WHERE id > ? ORDER BY id LIMIT 10', [$after]), 'id'));
        $errors = [];
        foreach ($ids as $mid) {
            try {
                IS::regenerate($mid);
            } catch (\Throwable $e) {
                $errors[] = "#$mid: " . $e->getMessage();
            }
        }
        $total = (int) DB::value('SELECT COUNT(*) FROM media');
        $done = (int) DB::value('SELECT COUNT(*) FROM media WHERE id <= ?', [$ids ? end($ids) : PHP_INT_MAX]);
        if (!$ids) {
            ActivityLog::log('media.regenerate', null, null, 'Regenerated all image variants');
        }
        return Response::json(['ok' => true, 'next' => $ids ? end($ids) : null, 'done' => min($done, $total), 'total' => $total, 'errors' => $errors]);
    }

    /* ------------------------------------------------------------------ */

    private function card(array $m, ?array $slot = null): array
    {
        $thumb = DB::one("SELECT path FROM media_variants WHERE media_id = ? AND crop_key = 'free' AND format = 'webp' ORDER BY width LIMIT 1", [$m['id']]);
        $large = DB::one("SELECT path FROM media_variants WHERE media_id = ? AND crop_key = 'free' AND format = 'webp' ORDER BY width DESC LIMIT 1", [$m['id']]);
        $fits = true;
        $why = null;
        if ($slot) {
            [$mw, $mh] = $slot['min'];
            // Largest crop of the slot ratio that fits in the image.
            [$cw, $ch] = [(int) $m['width'], (int) $m['height']];
            if ($slot['ratio']) {
                $r = $slot['ratio'][0] / $slot['ratio'][1];
                $cw / $ch > $r ? $cw = (int) floor($ch * $r) : $ch = (int) floor($cw / $r);
            }
            $fits = $cw >= $mw && $ch >= $mh;
            $why = $fits ? null : sprintf('Too small for this slot: %d×%d px, needs %d×%d px.', $m['width'], $m['height'], $mw, $mh);
        }
        return [
            'id' => (int) $m['id'],
            'name' => $m['original_name'],
            'alt' => (string) ($m['alt_text'] ?? ''),
            'folder' => $m['folder'],
            'width' => (int) $m['width'], 'height' => (int) $m['height'],
            'bytes' => IS::humanBytes((int) $m['original_bytes']),
            'color' => $m['dominant_color'],
            'focal' => [(float) $m['focal_x'], (float) $m['focal_y']],
            'low_res' => (bool) $m['is_low_res'],
            'used' => isset($m['is_used']) ? (bool) $m['is_used'] : (bool) IS::usage((int) $m['id']),
            'thumb' => $thumb['path'] ?? null,
            'large' => $large['path'] ?? null, // crop modal works on this preview; boxes are fractions
            'original' => admin_url('media/' . $m['id'] . '/original'),
            'fits' => $fits, 'why' => $why,
        ];
    }

    private static function usageLabel(array $u): string
    {
        return match ($u['entity_type']) {
            'settings' => 'Settings → ' . ucfirst(str_replace(['.', '_'], [' → ', ' '], $u['field_key'])),
            'university', 'level', 'field' => (static function () use ($u) {
                $def = \App\Services\EntityService::def($u['entity_type']);
                $name = (string) DB::value("SELECT name FROM {$def['table']} WHERE id = ?", [(int) $u['entity_id']]);
                $key = str_starts_with($u['field_key'], 'gallery') ? 'gallery' : preg_replace('/_media_id$/', '', $u['field_key']);
                return $def['label'] . ' → ' . ($name ?: '#' . $u['entity_id']) . ' · ' . str_replace('_', ' ', $key);
            })(),
            default => ucfirst($u['entity_type']) . ' #' . $u['entity_id'] . ' · ' . $u['field_key'],
        };
    }
}
