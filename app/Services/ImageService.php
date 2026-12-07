<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use GdImage;
use RuntimeException;

/**
 * Image pipeline (PLAN 12.1, 12.4). GD only (works on shared hosting).
 *
 *  ingest()    validate an upload, keep the original privately, compute dominant
 *              colour + LQIP, create the library ("free") variants.
 *  crop()      cut a slot crop (and the optional mobile crop) and write every width
 *              as AVIF + WebP (logos also PNG, social images JPG only).
 *  picture()   data for the picture() helper.
 *
 * Variant files: public/media/YYYY/MM/{hash}-{cropKey}-{boxHash}-{width}.{ext}
 * The box hash makes every new crop a new URL, so files can be cached forever.
 * Crop boxes are stored as fractions (0–1) of the original so "Replace file"
 * and "Regenerate" can re-apply them to any source size.
 */
final class ImageService
{
    public const FOLDERS = ['Brand', 'Home', 'Universities', 'Blog', 'Notices', 'Team', 'Misc'];
    public const MAX_PIXELS = 40_000_000;
    private const MIMES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
        'image/avif' => ['avif'],
        'image/gif'  => ['gif'],
    ];
    public const LIBRARY_WIDTHS = [400, 800, 1600];
    public const LOW_RES_WIDTH = 1200;

    public static function slots(): array
    {
        static $slots = null;
        return $slots ??= require base_path('app/config/image_slots.php');
    }

    public static function slot(string $id): array
    {
        $s = self::slots()[$id] ?? null;
        if ($s === null) {
            throw new RuntimeException("Unknown image slot: $id");
        }
        return $s + ['id' => $id];
    }

    public static function maxBytes(): int
    {
        return (int) config('media.max_upload_mb', 10) * 1024 * 1024;
    }

    public static function avifSupported(): bool
    {
        return function_exists('imageavif') && (gd_info()['AVIF Support'] ?? false);
    }

    /* ------------------------------------------------------------------ validation */

    /**
     * Validate an uploaded file. Returns [mime, ext, width, height].
     * Throws ImageException with a plain-English message.
     */
    public static function validate(string $tmp, string $originalName, ?array $slot = null): array
    {
        if (!is_file($tmp) || filesize($tmp) === 0) {
            throw new ImageException('The upload did not arrive. Please try again.');
        }
        $bytes = (int) filesize($tmp);
        if ($bytes > self::maxBytes()) {
            throw new ImageException(sprintf('This file is %s. The limit is %d MB — please export a smaller version.', self::humanBytes($bytes), self::maxBytes() / 1048576));
        }
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'svg' || $ext === 'svgz') {
            throw new ImageException('SVG files are not accepted for security reasons. Please upload a PNG instead.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        if (!isset(self::MIMES[$mime])) {
            throw new ImageException('This file type is not supported. Upload JPG, PNG, WEBP, AVIF or GIF.');
        }
        if (!in_array($ext, self::MIMES[$mime], true)) {
            throw new ImageException(sprintf('The file name ends in .%s but the file is really a %s. Please save it with the right extension.', $ext ?: '?', strtoupper(self::MIMES[$mime][0])));
        }
        $info = @getimagesize($tmp);
        if (!$info || $info[0] < 1 || $info[1] < 1) {
            throw new ImageException('This image could not be read. It may be damaged — try exporting it again.');
        }
        [$w, $h] = [$info[0], $info[1]];
        if ($mime === 'image/jpeg' && in_array(self::exifOrientation($tmp), [5, 6, 7, 8], true)) {
            [$w, $h] = [$h, $w];
        }
        if ($w * $h > self::MAX_PIXELS) {
            throw new ImageException(sprintf('This image is %d×%d px (%.0f megapixels). The limit is 40 megapixels.', $w, $h, $w * $h / 1e6));
        }
        if ($slot) {
            self::assertMinSize($w, $h, $slot);
        }
        return [$mime, self::MIMES[$mime][0], $w, $h];
    }

    public static function assertMinSize(int $w, int $h, array $slot, string $what = 'This image'): void
    {
        [$mw, $mh] = $slot['min'];
        if ($w < $mw || $h < $mh) {
            throw new ImageException(sprintf('%s is %d×%d px. This slot needs at least %d×%d px.', $what, $w, $h, $mw, $mh));
        }
    }

    /* ------------------------------------------------------------------ ingest */

    /** Store a new upload in the library. Returns the media row. Same file twice → same row. */
    public static function ingest(string $tmp, string $originalName, ?string $folder = null, ?int $userId = null, ?array $slot = null): array
    {
        [$mime, $ext, $w, $h] = self::validate($tmp, $originalName, $slot);
        $hash = substr(hash_file('sha256', $tmp), 0, 16);
        if ($existing = DB::one('SELECT * FROM media WHERE hash = ?', [$hash])) {
            return $existing + ['duplicate' => true];
        }

        $rel = 'originals/' . date('Y/m') . "/$hash.$ext";
        $dest = storage_path($rel);
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0775, true);
        }
        if (!copy($tmp, $dest)) {
            throw new RuntimeException('Could not save the original file.');
        }

        $img = self::load($dest, $mime);
        [$color, $lqip] = [self::dominantColor($img), self::lqip($img)];
        $hasAlpha = self::hasAlpha($img, $mime);

        $id = DB::insert('media', [
            'original_name' => mb_substr(self::cleanName($originalName), 0, 255),
            'original_path' => $rel,
            'original_mime' => $mime,
            'original_bytes' => (int) filesize($tmp),
            'width' => imagesx($img),
            'height' => imagesy($img),
            'hash' => $hash,
            'dominant_color' => $color,
            'lqip' => $lqip,
            'folder' => in_array($folder, self::FOLDERS, true) ? $folder : 'Misc',
            'is_low_res' => imagesx($img) < self::LOW_RES_WIDTH ? 1 : 0,
            'created_by' => $userId,
        ]);
        self::writeVariants($id, $hash, 'free', $img, null, self::LIBRARY_WIDTHS, $hasAlpha ? 'logo' : 'photo');
        imagedestroy($img);
        return DB::one('SELECT * FROM media WHERE id = ?', [$id]);
    }

    /** Replace the file behind a media item: keeps id + usages, re-applies every saved crop. */
    public static function replace(int $id, string $tmp, string $originalName): array
    {
        $m = self::find($id);
        [$mime, $ext] = self::validate($tmp, $originalName);
        $hash = substr(hash_file('sha256', $tmp), 0, 16);
        $clash = DB::value('SELECT id FROM media WHERE hash = ? AND id <> ?', [$hash, $id]);
        if ($clash) {
            throw new ImageException('This exact file is already in the library (item #' . $clash . ').');
        }
        $rel = 'originals/' . date('Y/m') . "/$hash.$ext";
        $dest = storage_path($rel);
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0775, true);
        }
        copy($tmp, $dest);
        if ($m['original_path'] !== $rel) {
            @unlink(storage_path($m['original_path']));
        }
        $img = self::load($dest, $mime);
        DB::update('media', [
            'original_name' => mb_substr(self::cleanName($originalName), 0, 255),
            'original_path' => $rel, 'original_mime' => $mime, 'original_bytes' => (int) filesize($tmp),
            'width' => imagesx($img), 'height' => imagesy($img), 'hash' => $hash,
            'dominant_color' => self::dominantColor($img), 'lqip' => self::lqip($img),
            'is_low_res' => imagesx($img) < self::LOW_RES_WIDTH ? 1 : 0,
        ], 'id = ?', [$id]);
        imagedestroy($img);
        self::regenerate($id);
        return self::find($id);
    }

    /* ------------------------------------------------------------------ crops */

    /**
     * Create the crop(s) for a slot. Boxes are fractions {x,y,w,h} of the original
     * (from the crop modal); null = automatic crop around the focal point.
     * Returns the picture() data array.
     */
    public static function crop(int $id, string $slotId, ?array $box = null, ?array $mobileBox = null, ?array $focal = null): array
    {
        $slot = self::slot($slotId);
        $m = self::find($id);
        if ($focal !== null) {
            DB::update('media', ['focal_x' => self::clamp01($focal[0]), 'focal_y' => self::clamp01($focal[1])], 'id = ?', [$id]);
            $m['focal_x'] = self::clamp01($focal[0]);
            $m['focal_y'] = self::clamp01($focal[1]);
        }
        $img = self::load(storage_path($m['original_path']), $m['original_mime']);
        try {
            $box = self::normaliseBox($box, $slot['ratio'], $m);
            self::assertMinSize((int) round($box['w'] * $m['width']), (int) round($box['h'] * $m['height']), $slot, 'This crop');
            self::cutAndWrite($id, $m['hash'], $slotId, $img, $box, $slot['widths'], $slot['kind']);

            if (!empty($slot['mobile'])) {
                $mb = self::normaliseBox($mobileBox, $slot['mobile']['ratio'], $m);
                self::assertMinSize((int) round($mb['w'] * $m['width']), (int) round($mb['h'] * $m['height']), ['min' => $slot['mobile']['min']], 'The mobile crop');
                self::cutAndWrite($id, $m['hash'], $slotId . '-m', $img, $mb, $slot['mobile']['widths'], $slot['kind']);
            }
        } finally {
            imagedestroy($img);
        }
        return self::picture($id, $slotId);
    }

    /** Re-run every saved crop (after replace, or "Regenerate variants"). */
    public static function regenerate(int $id): int
    {
        $m = self::find($id);
        $img = self::load(storage_path($m['original_path']), $m['original_mime']);
        $count = 0;
        try {
            $hasAlpha = self::hasAlpha($img, $m['original_mime']);
            self::writeVariants($id, $m['hash'], 'free', $img, null, self::LIBRARY_WIDTHS, $hasAlpha ? 'logo' : 'photo');
            $count++;
            $crops = DB::all("SELECT crop_key, MIN(crop_box) AS box FROM media_variants WHERE media_id = ? AND crop_key <> 'free' GROUP BY crop_key", [$id]);
            foreach ($crops as $c) {
                $slotId = preg_replace('/-m$/', '', $c['crop_key']);
                if (!isset(self::slots()[$slotId])) {
                    continue;
                }
                $slot = self::slot($slotId);
                $isMobile = str_ends_with($c['crop_key'], '-m');
                $box = json_decode((string) $c['box'], true) ?: null;
                $ratio = $isMobile ? $slot['mobile']['ratio'] : $slot['ratio'];
                $widths = $isMobile ? $slot['mobile']['widths'] : $slot['widths'];
                self::cutAndWrite($id, $m['hash'], $c['crop_key'], $img, self::normaliseBox($box, $ratio, $m), $widths, $slot['kind']);
                $count++;
            }
        } finally {
            imagedestroy($img);
        }
        return $count;
    }

    private static function cutAndWrite(int $id, string $hash, string $cropKey, GdImage $src, array $box, array $widths, string $kind): void
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $x = (int) round($box['x'] * $sw);
        $y = (int) round($box['y'] * $sh);
        $w = max(1, min($sw - $x, (int) round($box['w'] * $sw)));
        $h = max(1, min($sh - $y, (int) round($box['h'] * $sh)));
        $cut = self::canvas($w, $h);
        imagecopy($cut, $src, 0, 0, $x, $y, $w, $h);
        self::writeVariants($id, $hash, $cropKey, $cut, $box, $widths, $kind);
        imagedestroy($cut);
    }

    /** Resize to each width (never upscale) and encode. Replaces older files of the same crop key. */
    private static function writeVariants(int $id, string $hash, string $cropKey, GdImage $img, ?array $box, array $widths, string $kind): void
    {
        $w0 = imagesx($img);
        $h0 = imagesy($img);
        $boxHash = substr(md5(json_encode($box) . $w0 . 'x' . $h0), 0, 6);
        $dirRel = 'media/' . date('Y/m');
        $dir = public_path($dirRel);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $formats = match ($kind) {
            'social' => ['jpg'],
            // No AVIF for logos: its colour subsampling smears thin coloured edges. Lossless WebP + PNG stay pixel-sharp.
            'logo'   => ['webp', 'png'],
            default  => array_merge(self::avifSupported() ? ['avif'] : [], ['webp']),
        };

        // Only widths up to the source; if the source is smaller than every width, keep its own width.
        $use = array_values(array_filter($widths, static fn ($w) => $w <= $w0));
        if (!$use || ($cropKey !== 'free' && max($use) < $w0 && $w0 < max($widths))) {
            $use[] = $w0; // small source: keep its full width as the largest file (still no upscaling)
        }

        $old = DB::all('SELECT path FROM media_variants WHERE media_id = ? AND crop_key = ?', [$id, $cropKey]);
        DB::query('DELETE FROM media_variants WHERE media_id = ? AND crop_key = ?', [$id, $cropKey]);
        $written = [];

        foreach ($use as $w) {
            $h = max(1, (int) round($h0 * $w / $w0));
            $scaled = $w === $w0 ? $img : self::resize($img, $w, $h);
            if ($w < 800 && $w !== $w0 && $kind !== 'logo') {
                self::sharpen($scaled);
            }
            foreach ($formats as $fmt) {
                $name = "$hash-$cropKey-$boxHash-$w.$fmt";
                $path = "$dir/$name";
                self::encode($scaled, $path, $fmt, $kind);
                $written[] = "/$dirRel/$name";
                DB::insert('media_variants', [
                    'media_id' => $id, 'crop_key' => $cropKey, 'format' => $fmt,
                    'width' => $w, 'height' => $h, 'path' => "/$dirRel/$name",
                    'bytes' => (int) filesize($path), 'crop_box' => $box ? json_encode($box) : null,
                ]);
            }
            if ($scaled !== $img) {
                imagedestroy($scaled);
            }
        }
        foreach ($old as $o) {
            if (!in_array($o['path'], $written, true)) {
                @unlink(public_path(ltrim($o['path'], '/')));
            }
        }
    }

    private static function encode(GdImage $img, string $path, string $fmt, string $kind): void
    {
        $ok = match ($fmt) {
            // Logos are small flat graphics: keep them crisp (near-lossless AVIF, lossless WebP).
            'avif' => imageavif($img, $path, $kind === 'logo' ? 95 : 52, 6),
            'webp' => imagewebp($img, $path, $kind === 'logo' ? IMG_WEBP_LOSSLESS : 76),
            'png'  => imagepng($img, $path, 9),
            'jpg'  => imagejpeg(self::flatten($img), $path, 82),
        };
        if (!$ok || !is_file($path)) {
            throw new RuntimeException("Could not write $fmt variant.");
        }
    }

    /* ------------------------------------------------------------------ output */

    /** picture() data for a slot crop (or the library "free" set). Null when nothing exists. */
    public static function picture(int $id, string $cropKey = 'free', ?string $alt = null): ?array
    {
        $m = DB::one('SELECT * FROM media WHERE id = ?', [$id]);
        if (!$m) {
            return null;
        }
        $set = self::variantSet($id, $cropKey);
        if (!$set) {
            $set = self::variantSet($id, 'free');
        }
        if (!$set) {
            return null;
        }
        // Logos (transparent graphics) get no blurred placeholder: it would show through the empty areas as a haze.
        $isLogo = (self::slots()[$cropKey]['kind'] ?? '') === 'logo' || in_array('png', $set['formats'] ?? [], true);
        $data = $set + [
            'alt' => $alt ?? (string) ($m['alt_text'] ?? ''),
            'color' => $isLogo ? null : $m['dominant_color'],
            'lqip' => $isLogo ? null : $m['lqip'],
            'focal' => [(float) $m['focal_x'], (float) $m['focal_y']],
        ];
        if ($cropKey !== 'free' && ($mob = self::variantSet($id, $cropKey . '-m'))) {
            $data['mobile'] = $mob;
        }
        return $data;
    }

    private static function variantSet(int $id, string $cropKey): ?array
    {
        $rows = DB::all('SELECT format, width, height, path FROM media_variants WHERE media_id = ? AND crop_key = ? ORDER BY width', [$id, $cropKey]);
        if (!$rows) {
            return null;
        }
        $formats = array_values(array_unique(array_column($rows, 'format')));
        // Fallback order for <img>: webp, then png/jpg. AVIF is only ever a <source>.
        usort($formats, static fn ($a, $b) => array_search($a, ['avif', 'webp', 'png', 'jpg'], true) <=> array_search($b, ['avif', 'webp', 'png', 'jpg'], true));
        if (in_array('png', $formats, true) && in_array('webp', $formats, true)) {
            $formats = array_values(array_diff($formats, ['png']));
        }
        $largest = end($rows);
        return [
            'base' => (string) preg_replace('/-\d+\.\w+$/', '', $largest['path']),
            'widths' => array_values(array_unique(array_map('intval', array_column($rows, 'width')))),
            'width' => (int) $largest['width'],
            'height' => (int) $largest['height'],
            'formats' => $formats,
        ];
    }

    /* ------------------------------------------------------------------ library helpers */

    public static function find(int $id): array
    {
        $m = DB::one('SELECT * FROM media WHERE id = ?', [$id]);
        if (!$m) {
            throw new ImageException('This image no longer exists.');
        }
        return $m;
    }

    public static function usage(int $id): array
    {
        return DB::all('SELECT entity_type, entity_id, field_key FROM media_usage WHERE media_id = ? ORDER BY entity_type, entity_id', [$id]);
    }

    /** Record that an entity field uses an image (or nothing). Call on every save. */
    public static function track(string $entityType, int $entityId, string $fieldKey, ?int $mediaId): void
    {
        DB::query('DELETE FROM media_usage WHERE entity_type = ? AND entity_id = ? AND field_key = ?', [$entityType, $entityId, $fieldKey]);
        if ($mediaId) {
            DB::query('INSERT IGNORE INTO media_usage (media_id, entity_type, entity_id, field_key) VALUES (?, ?, ?, ?)', [$mediaId, $entityType, $entityId, $fieldKey]);
        }
    }

    /** Delete an unused item with every file. Throws if it is still used somewhere. */
    public static function delete(int $id): void
    {
        $m = self::find($id);
        if (self::usage($id)) {
            throw new ImageException('This image is still used on the website. Remove it from those places first.');
        }
        foreach (DB::all('SELECT path FROM media_variants WHERE media_id = ?', [$id]) as $v) {
            @unlink(public_path(ltrim($v['path'], '/')));
        }
        @unlink(storage_path($m['original_path']));
        DB::query('DELETE FROM media WHERE id = ?', [$id]);
    }

    public static function humanBytes(int $b): string
    {
        return match (true) {
            $b >= 1048576 => number_format($b / 1048576, 1) . ' MB',
            $b >= 1024    => number_format($b / 1024) . ' KB',
            default       => $b . ' B',
        };
    }

    /* ------------------------------------------------------------------ GD internals */

    private static function load(string $path, string $mime): GdImage
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            'image/avif' => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : false,
            'image/gif'  => @imagecreatefromgif($path), // first frame only
            default      => false,
        };
        if (!$img instanceof GdImage) {
            throw new ImageException('This image could not be opened by the server. Try saving it as JPG or PNG.');
        }
        if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
        if ($mime === 'image/jpeg') {
            $img = self::orient($img, self::exifOrientation($path));
        }
        return $img;
    }

    private static function exifOrientation(string $path): int
    {
        if (!function_exists('exif_read_data')) {
            return 1;
        }
        $exif = @exif_read_data($path);
        return (int) ($exif['Orientation'] ?? 1);
    }

    private static function orient(GdImage $img, int $o): GdImage
    {
        if (in_array($o, [2, 4, 5, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($o) { 3, 4 => 180, 5, 6 => -90, 7, 8 => 90, default => 0 };
        if ($angle !== 0) {
            $r = imagerotate($img, $angle, 0);
            imagedestroy($img);
            $img = $r;
            imagealphablending($img, false);
            imagesavealpha($img, true);
        }
        return $img;
    }

    private static function canvas(int $w, int $h): GdImage
    {
        $c = imagecreatetruecolor($w, $h);
        imagealphablending($c, false);
        imagesavealpha($c, true);
        imagefill($c, 0, 0, imagecolorallocatealpha($c, 0, 0, 0, 127));
        return $c;
    }

    private static function resize(GdImage $src, int $w, int $h): GdImage
    {
        $dst = self::canvas($w, $h);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        return $dst;
    }

    private static function sharpen(GdImage $img): void
    {
        $k = [[0, -0.6, 0], [-0.6, 3.4, -0.6], [0, -0.6, 0]];
        imageconvolution($img, $k, 1.0, 0);
    }

    private static function flatten(GdImage $img): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $out = imagecreatetruecolor($w, $h);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagealphablending($out, true);
        imagecopy($out, $img, 0, 0, 0, 0, $w, $h);
        return $out;
    }

    private static function hasAlpha(GdImage $img, string $mime): bool
    {
        if (!in_array($mime, ['image/png', 'image/webp', 'image/avif', 'image/gif'], true)) {
            return false;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $step = max(1, (int) floor(min($w, $h) / 40));
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 8) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function dominantColor(GdImage $img): string
    {
        $one = imagecreatetruecolor(1, 1);
        imagefill($one, 0, 0, imagecolorallocate($one, 255, 255, 255));
        imagealphablending($one, true);
        imagecopyresampled($one, $img, 0, 0, 0, 0, 1, 1, imagesx($img), imagesy($img));
        $c = imagecolorat($one, 0, 0);
        imagedestroy($one);
        return sprintf('#%02X%02X%02X', ($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF);
    }

    /** ~20 px wide blurred WebP as a data URI (≈ 250–400 bytes). */
    private static function lqip(GdImage $img): string
    {
        $w = 20;
        $h = max(1, (int) round(imagesy($img) * $w / imagesx($img)));
        $small = imagecreatetruecolor($w, $h);
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
        imagealphablending($small, true);
        imagecopyresampled($small, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
        imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        ob_start();
        imagewebp($small, null, 40);
        imagedestroy($small);
        return 'data:image/webp;base64,' . base64_encode((string) ob_get_clean());
    }

    /**
     * A valid box (fractions) for the ratio. Null → the largest box of that ratio,
     * centred on the focal point. A given box is clamped inside the image.
     */
    private static function normaliseBox(?array $box, ?array $ratio, array $m): array
    {
        $W = (int) $m['width'];
        $H = (int) $m['height'];
        if ($box && isset($box['x'], $box['y'], $box['w'], $box['h']) && $box['w'] > 0 && $box['h'] > 0) {
            $b = array_map(static fn ($v) => (float) $v, ['x' => $box['x'], 'y' => $box['y'], 'w' => $box['w'], 'h' => $box['h']]);
            $b['w'] = min(1.0, $b['w']);
            $b['h'] = min(1.0, $b['h']);
            $b['x'] = max(0.0, min(1.0 - $b['w'], $b['x']));
            $b['y'] = max(0.0, min(1.0 - $b['h'], $b['y']));
            return array_map(static fn ($v) => round($v, 5), $b);
        }
        if ($ratio === null) {
            return ['x' => 0.0, 'y' => 0.0, 'w' => 1.0, 'h' => 1.0];
        }
        $target = $ratio[0] / $ratio[1];
        if ($W / $H > $target) {          // too wide → full height
            $h = $H;
            $w = $H * $target;
        } else {                         // too tall → full width
            $w = $W;
            $h = $W / $target;
        }
        $fx = (float) ($m['focal_x'] ?? 0.5) * $W;
        $fy = (float) ($m['focal_y'] ?? 0.5) * $H;
        $x = max(0, min($W - $w, $fx - $w / 2));
        $y = max(0, min($H - $h, $fy - $h / 2));
        return ['x' => round($x / $W, 5), 'y' => round($y / $H, 5), 'w' => round($w / $W, 5), 'h' => round($h / $H, 5)];
    }

    private static function clamp01(mixed $v): float
    {
        return round(max(0.0, min(1.0, (float) $v)), 3);
    }

    private static function cleanName(string $name): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}\s._()-]+/u', '', basename($name))) ?: 'image';
    }
}
