<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Data shared by every public page: header/footer menus, mega-menu lists,
 * social links. Menus are defined here until the Menus admin (Phase 11)
 * moves them to the `menus` / `menu_items` tables with the same shape.
 */
final class SiteData
{
    private static array $memo = [];

    private static function memo(string $key, callable $fn): mixed
    {
        if (!array_key_exists($key, self::$memo)) {
            try {
                self::$memo[$key] = $fn();
            } catch (\Throwable) {
                self::$memo[$key] = [];
            }
        }
        return self::$memo[$key];
    }

    public static function universities(): array
    {
        return self::memo('unis', static fn () => DB::all(
            "SELECT id, slug, name, short_name, city, logo_media_id FROM universities WHERE status = 'published' ORDER BY sort_order, name"
        ));
    }

    public static function levels(): array
    {
        return self::memo('levels', static fn () => DB::all('SELECT id, slug, name, short_text, card_desc, card_media_id, typical_duration, icon FROM programme_levels WHERE is_visible = 1 ORDER BY sort_order'));
    }

    public static function fields(): array
    {
        return self::memo('fields', static fn () => DB::all('SELECT id, slug, name, subtitle, icon FROM study_fields WHERE is_visible = 1 ORDER BY sort_order'));
    }

    /** True if a notice was published in the last 7 days (red dot on "Notices"). */
    public static function hasFreshNotice(): bool
    {
        return (bool) self::memo('fresh', static fn () => (int) DB::value(
            "SELECT COUNT(*) FROM notices WHERE status = 'published' AND published_at >= NOW() - INTERVAL 7 DAY"
        ) > 0);
    }

    /** Social profiles that have a URL (PLAN 22.1: hidden until real links exist). */
    /** Social profiles in the order set in Settings → Social (rows with an empty link are skipped). */
    public static function social(): array
    {
        $labels = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'x' => 'X', 'whatsapp' => 'WhatsApp'];
        $out = [];
        foreach ((array) setting('social.links', []) as $r) {
            $key = (string) ($r['key'] ?? '');
            $url = trim((string) ($r['url'] ?? ''));
            if (isset($labels[$key]) && $url !== '') {
                $out[] = ['key' => $key, 'label' => $labels[$key], 'url' => $url];
            }
        }
        return $out;
    }

    /** Approximate centre of Malaysian university towns [lat, lng], for the Why Malaysia map. */
    public const CITY_COORDS = [
        'kuala lumpur' => [3.139, 101.687], 'petaling jaya' => [3.107, 101.607], 'subang jaya' => [3.049, 101.581],
        'bandar sunway' => [3.067, 101.604], 'shah alam' => [3.073, 101.518], 'kota damansara' => [3.155, 101.583],
        'cyberjaya' => [2.922, 101.650], 'putrajaya' => [2.926, 101.696], 'nilai' => [2.817, 101.800],
        'bukit jalil' => [3.055, 101.692], 'cheras' => [3.106, 101.726], 'klang' => [3.044, 101.445],
        'seremban' => [2.725, 101.938], 'semenyih' => [2.951, 101.843], 'kajang' => [2.993, 101.787],
        'melaka' => [2.189, 102.251], 'johor bahru' => [1.492, 103.741], 'ipoh' => [4.597, 101.090],
        'george town' => [5.414, 100.329], 'penang' => [5.414, 100.329], 'kota bharu' => [6.125, 102.238],
    ];

    /** [lat, lng] for a university: its own coordinates if set, else its city's; null if unknown. */
    public static function coords(array $u): ?array
    {
        if (is_numeric($u['map_lat'] ?? null) && is_numeric($u['map_lng'] ?? null)) {
            return [(float) $u['map_lat'], (float) $u['map_lng']];
        }
        return self::CITY_COORDS[mb_strtolower(trim((string) ($u['city'] ?? '')))] ?? null;
    }

    /** "City, Country" for a university (country defaults to Malaysia). */
    public static function location(array $u): string
    {
        $country = trim((string) ($u['country'] ?? '')) ?: 'Malaysia';
        return implode(', ', array_filter([trim((string) ($u['city'] ?? '')), $country]));
    }

    /** University monogram, e.g. "TU", "MMU" (PLAN 1.4). */
    public static function monogram(array $u): string
    {
        $short = trim((string) ($u['short_name'] ?? ''));
        if ($short !== '') {
            return mb_strtoupper(mb_substr($short, 0, 4));
        }
        $words = array_filter(preg_split('/\s+/', preg_replace('/\(.*?\)/', '', (string) $u['name'])) ?: [], static fn ($w) => ctype_upper(mb_substr($w, 0, 1)));
        return mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 3))));
    }

    /** Main header navigation (PLAN 5.2). */
    public static function headerMenu(): array
    {
        return [
            ['label' => 'Home', 'url' => '/', 'mobile_only' => true], // the logo is the home link on desktop
            ['label' => 'About', 'url' => '/about'],
            ['label' => 'Study in Malaysia', 'url' => '/study-levels', 'type' => 'mega_study'],
            ['label' => 'Universities', 'url' => '/universities', 'type' => 'mega_universities'],
            ['label' => 'Apply Process', 'url' => '/process'],
            ['label' => 'Notices', 'url' => '/notices', 'dot' => self::hasFreshNotice()],
            ['label' => 'Blog', 'url' => '/blog'],
            ['label' => 'Contact', 'url' => '/contact'],
        ];
    }

    /** "Study in Malaysia" mega menu columns. */
    public static function studyMega(): array
    {
        return [
            'Study Levels' => array_map(static fn ($l) => ['label' => $l['name'], 'url' => '/study-levels/' . $l['slug'], 'icon' => $l['icon'] ?: 'graduation-cap', 'desc' => (string) $l['short_text']], self::levels()),
            'Fields of Study' => array_map(static fn ($f) => ['label' => $f['name'], 'url' => '/fields-of-study/' . $f['slug']], self::fields()),
        ];
    }

    /** "View all" link under each Study in Malaysia menu column. */
    public static function studyMegaAll(): array
    {
        return ['Study Levels' => ['All study levels', '/study-levels'], 'Fields of Study' => ['All fields of study', '/fields-of-study']];
    }

    public static function footerColumns(): array
    {
        return [
            'Quick Links' => [
                ['About', '/about'], ['Notices', '/notices'], ['Blog', '/blog'], ['FAQ', '/faq'], ['Contact', '/contact'],
            ],
            'Study in Malaysia' => [
                ['Why Malaysia', '/#why-malaysia'], ['Study Levels', '/study-levels'], ['Fields of Study', '/fields-of-study'],
                ['Universities', '/universities'], ['Apply Process', '/process'],
            ],
        ];
    }

    /** Footer bottom links from Settings → Header & footer (defaults if none are set). */
    public static function legalLinks(): array
    {
        $rows = (array) setting('layout.legal_links', []);
        $out = [];
        foreach ($rows as $r) {
            if (trim((string) ($r['label'] ?? '')) !== '' && trim((string) ($r['url'] ?? '')) !== '') {
                $out[] = [(string) $r['label'], (string) $r['url']];
            }
        }
        return $out ?: [['Privacy Policy', '/privacy-policy'], ['Terms of Use', '/terms']];
    }
}
