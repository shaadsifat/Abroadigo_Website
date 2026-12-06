<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/** Home hero slider (PLAN 6.2 S1, 19.1): slides with dates, art-directed mobile images, settings. */
final class SliderService
{
    public const MAX_SLIDES = 8;

    public static function settings(): array
    {
        $i = (int) setting('slider.interval', 5);
        return [
            'autoplay' => (bool) setting('slider.autoplay', true),
            'interval' => max(3, min(10, $i ?: 5)),
            'transition' => setting('slider.transition', 'slide') === 'fade' ? 'fade' : 'slide',
            'arrows' => (bool) setting('slider.arrows', true),
            'dots' => (bool) setting('slider.dots', true),
        ];
    }

    public static function all(): array
    {
        return DB::all('SELECT * FROM hero_slides ORDER BY sort_order, id');
    }

    /** Slides visitors see right now (visible + inside their date window). */
    public static function live(): array
    {
        return DB::all('SELECT * FROM hero_slides WHERE is_visible = 1
                          AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at > NOW())
                        ORDER BY sort_order, id LIMIT ' . self::MAX_SLIDES);
    }

    /** Picture data for one slide: desktop 8:3 crop + phone source (own mobile image, else the art-directed crop). */
    public static function picture(array $slide): ?array
    {
        $pic = ImageService::picture((int) $slide['desktop_media_id'], 'hero_slide', (string) $slide['alt_text']);
        if (!$pic) {
            return null;
        }
        if (!empty($slide['mobile_media_id'])) {
            $m = ImageService::picture((int) $slide['mobile_media_id'], 'hero_slide_mobile');
            if ($m) {
                $pic['mobile'] = array_intersect_key($m, array_flip(['base', 'widths', 'formats', 'width', 'height']));
            }
        }
        return $pic;
    }

    public static function link(array $slide): ?array
    {
        $l = $slide['link'] ? json_decode((string) $slide['link'], true) : null;
        return is_array($l) ? Sections::href($l) : null;
    }

    /** <link rel=preload> tags for slide 1 (the LCP element), desktop and phone. */
    public static function preload(): string
    {
        $slides = self::live();
        $pic = $slides ? self::picture($slides[0]) : null;
        if (!$pic) {
            return '';
        }
        $set = static fn (array $s, string $fmt) => implode(', ', array_map(static fn ($w) => $s['base'] . '-' . $w . '.' . $fmt . ' ' . $w . 'w', $s['widths']));
        $fmt = in_array('avif', $pic['formats'], true) ? 'avif' : $pic['formats'][0];
        $out = '';
        if (!empty($pic['mobile'])) {
            $mf = in_array('avif', $pic['mobile']['formats'], true) ? 'avif' : $pic['mobile']['formats'][0];
            $out .= '<link rel="preload" as="image" type="image/' . $mf . '" imagesrcset="' . e($set($pic['mobile'], $mf)) . '" imagesizes="100vw" media="(max-width: 767px)" fetchpriority="high">';
            $out .= '<link rel="preload" as="image" type="image/' . $fmt . '" imagesrcset="' . e($set($pic, $fmt)) . '" imagesizes="100vw" media="(min-width: 768px)" fetchpriority="high">';
        } else {
            $out .= '<link rel="preload" as="image" type="image/' . $fmt . '" imagesrcset="' . e($set($pic, $fmt)) . '" imagesizes="100vw" fetchpriority="high">';
        }
        return $out;
    }
}
