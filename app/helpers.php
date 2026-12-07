<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;
use App\Core\Session;
use App\Core\Settings;

/** Read an environment value loaded from .env. */
function env(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

/** Read config with dot notation: config('app.url'). */
function config(string $key, mixed $default = null): mixed
{
    static $config = null;
    $config ??= require BASE_PATH . '/app/config/config.php';
    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Escape for HTML output. Use in every template. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(string $path = ''): string
{
    return BASE_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function storage_path(string $path = ''): string
{
    return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
}

function public_path(string $path = ''): string
{
    return base_path('public' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
}

/** Absolute URL on this site. */
function url(string $path = ''): string
{
    return config('app.url') . '/' . ltrim($path, '/');
}

/** Admin URL, respecting the configurable ADMIN_PATH. */
function admin_url(string $path = ''): string
{
    $base = '/' . config('app.admin_path', 'admin');
    return $path === '' ? $base : $base . '/' . ltrim($path, '/');
}

/**
 * Hashed asset URL from public/assets/build/manifest.json (written by
 * scripts/build_assets.php). Falls back to the source file in development.
 */
function asset(string $path): string
{
    static $manifest = null;
    if ($manifest === null) {
        $file = public_path('assets/build/manifest.json');
        $manifest = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
    }
    $path = ltrim($path, '/');
    if (isset($manifest[$path])) {
        return '/assets/build/' . $manifest[$path];
    }
    return '/assets/' . $path;
}

/** Read a setting: setting('contact.whatsapp_display'). */
function setting(string $key, mixed $default = null): mixed
{
    return Settings::get($key, $default);
}

/** Hidden CSRF input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Previous form input after a validation redirect. */
function old(string $key, string $default = ''): string
{
    $old = Session::get('_old', []);
    return isset($old[$key]) ? (string) $old[$key] : $default;
}

/**
 * WhatsApp link builder (PLAN 8.3). The site never outputs tel: links.
 */
function wa_link(?string $text = null): string
{
    $number = preg_replace('/\D+/', '', (string) setting('contact.whatsapp_e164', '8801345992211'));
    $link = 'https://wa.me/' . $number;
    if ($text !== null && $text !== '') {
        $link .= '?text=' . rawurlencode($text);
    }
    return $link;
}

/** Inline SVG icon from the sprite. */
function icon(string $name, string $class = 'icon', ?string $label = null): string
{
    $aria = $label !== null ? 'role="img" aria-label="' . e($label) . '"' : 'aria-hidden="true"';
    return '<svg class="' . e($class) . '" ' . $aria . ' focusable="false"><use href="' . e(asset('icons/sprite.svg')) . '#i-' . e($name) . '"></use></svg>';
}

/** Human readable "x minutes ago". */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $diff = time() - strtotime($datetime);
    return match (true) {
        $diff < 60      => 'just now',
        $diff < 3600    => floor($diff / 60) . ' min ago',
        $diff < 86400   => floor($diff / 3600) . ' h ago',
        $diff < 604800  => floor($diff / 86400) . ' d ago',
        default         => date('j M Y', strtotime($datetime)),
    };
}

function is_cli(): bool
{
    return PHP_SAPI === 'cli';
}

/**
 * Responsive <picture> (PLAN 12.5). $img describes one generated image set:
 *   base     '/media/2026/12/a1b2-16x9'  → files are {base}-{w}.{avif|webp}
 *   widths   [400, 640, 960, 1600]        width/height  intrinsic size of the largest crop
 *   alt      string ('' = decorative)     formats       ['avif','webp']
 *   color    '#C9D6E3' dominant colour    lqip          'data:image/webp;base64,…'
 *   focal    [0.5, 0.35] focal point       mobile        same shape (art direction < 768 px)
 * $opts: sizes, class, priority (LCP image: eager + fetchpriority=high), img_class
 */
function picture(array $img, array $opts = []): string
{
    $formats = $img['formats'] ?? ['avif', 'webp'];
    $widths = $img['widths'] ?? [];
    sort($widths);
    $sizes = $opts['sizes'] ?? '100vw';
    $srcset = static fn (array $set, string $fmt): string => implode(', ', array_map(
        static fn ($w) => e($set['base'] . '-' . $w . '.' . $fmt) . ' ' . $w . 'w',
        $set['widths']
    ));

    // Placeholder (dominant colour + blurred LQIP) sits on the wrapper; the image fades in over it.
    $bg = [];
    if (!empty($img['color'])) {
        $bg[] = 'background-color:' . $img['color'];
    }
    if (!empty($img['lqip'])) {
        $bg[] = 'background-image:url(' . $img['lqip'] . ')';
    }
    $html = '<picture class="pic' . (!empty($opts['class']) ? ' ' . e($opts['class']) : '') . '"'
        . ($bg ? ' style="' . e(implode(';', $bg)) . '"' : '') . '>';
    if (!empty($img['mobile'])) {
        $m = $img['mobile'];
        sort($m['widths']);
        foreach ($m['formats'] ?? $formats as $fmt) {
            $html .= '<source media="(max-width: 767px)" type="image/' . $fmt . '" srcset="' . $srcset($m, $fmt) . '" sizes="100vw" width="' . (int) $m['width'] . '" height="' . (int) $m['height'] . '">';
        }
    }
    foreach ($formats as $fmt) {
        if ($fmt === end($formats) && count($formats) > 1) {
            break; // last format is the <img> fallback
        }
        $html .= '<source type="image/' . $fmt . '" srcset="' . $srcset($img, $fmt) . '" sizes="' . e($sizes) . '">';
    }
    $fallback = end($formats);
    $mid = $widths[(int) floor((count($widths) - 1) / 2)] ?? 0;

    $style = [];
    if (!empty($img['focal'])) {
        $style[] = sprintf('object-position:%s%% %s%%', round($img['focal'][0] * 100, 1), round($img['focal'][1] * 100, 1));
    }
    $priority = !empty($opts['priority']);
    $html .= '<img src="' . e($img['base'] . '-' . $mid . '.' . $fallback) . '"'
        . ' srcset="' . $srcset($img, $fallback) . '" sizes="' . e($sizes) . '"'
        . ' width="' . (int) $img['width'] . '" height="' . (int) $img['height'] . '"'
        . ' alt="' . e($img['alt'] ?? '') . '"'
        . ($priority ? ' loading="eager" fetchpriority="high"' : ' loading="lazy" data-fade')
        . ' decoding="async"'
        . (!empty($opts['img_class']) ? ' class="' . e($opts['img_class']) . '"' : '')
        . ($style ? ' style="' . e(implode(';', $style)) . '"' : '')
        . '>';
    return $html . '</picture>';
}

/** Public text: strips the "[DUMMY]" admin marker so it never shows on the site (PLAN 22.3). */
function pt(?string $text): string
{
    return e(trim((string) preg_replace('/\[DUMMY[^\]]*\]\s*/i', '', (string) $text)));
}

/** Current request path, for active navigation states. */
function current_path(): string
{
    return '/' . trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
}

function is_current(string $url): bool
{
    $path = current_path();
    $url = '/' . trim((string) parse_url($url, PHP_URL_PATH), '/');
    return $url === '/' ? $path === '/' : ($path === $url || str_starts_with($path, $url . '/'));
}

/** Display + link pair for the WhatsApp number (never tel: — PLAN 8.3). */
function wa_display(): string
{
    return (string) setting('contact.whatsapp_display', '+880 1345-992211');
}

/** Default WhatsApp message for a context: generic|university|service|level|notice. */
function wa_msg(string $context = 'generic', array $vars = []): string
{
    $text = (string) setting('whatsapp.msg_' . $context, (string) setting('whatsapp.msg_generic', "Hi Abroadigo, I'd like free guidance about studying in Malaysia."));
    foreach ($vars as $k => $v) {
        $text = str_replace('{' . $k . '}', (string) $v, $text);
    }
    return $text;
}

/** Brand logo icon from the sprite (Simple Icons): whatsapp, facebook, instagram, youtube, tiktok, linkedin, x. */
function brand_icon(string $name, string $class = 'icon icon--brand', ?string $label = null): string
{
    $aria = $label !== null ? 'role="img" aria-label="' . e($label) . '"' : 'aria-hidden="true"';
    return '<svg class="' . e($class) . '" ' . $aria . ' focusable="false"><use href="' . e(asset('icons/sprite.svg')) . '#b-' . e($name) . '"></use></svg>';
}

/** The standard white "Chat on WhatsApp" button (PLAN 4.5 btn-whatsapp). */
function wa_button(string $label = 'Chat on WhatsApp', ?string $message = null, string $extraClass = '', array $track = []): string
{
    $href = wa_link($message ?? wa_msg());
    $attrs = '';
    foreach ($track as $k => $v) {
        $attrs .= ' data-' . e($k) . '="' . e($v) . '"';
    }
    return '<a class="btn btn-whatsapp ' . e($extraClass) . '" href="' . e($href) . '" target="_blank" rel="noopener" data-wa' . $attrs . '>'
        . '<span class="wa-dot">' . brand_icon('whatsapp') . '</span>' . e($label) . '</a>';
}

/** Resolve an admin-entered link: "whatsapp" → wa.me link, otherwise the URL as given. */
function resolve_link(string $url): string
{
    return strtolower(trim($url)) === 'whatsapp' ? wa_link(wa_msg()) : $url;
}

/**
 * Responsive image for a media library item in a slot (PLAN 12.5).
 * Returns '' when the item or its crop is missing, so templates can fall back.
 */
function media_picture(?int $mediaId, string $slotOrCrop = 'free', array $opts = []): string
{
    if (!$mediaId) {
        return '';
    }
    $data = \App\Services\ImageService::picture($mediaId, $slotOrCrop, $opts['alt'] ?? null);
    if ($data === null) {
        return '';
    }
    $slots = \App\Services\ImageService::slots();
    $opts['sizes'] ??= $slots[$slotOrCrop]['sizes'] ?? '100vw';
    return picture($data, $opts);
}

/** Absolute URL of a social share image (og_image crop, JPG). Falls back to Settings → SEO default. */
function og_image_url(?int $mediaId): ?string
{
    $mediaId = $mediaId ?: (int) setting('seo.og_default_image', 0);
    if (!$mediaId) {
        return null;
    }
    $pic = \App\Services\ImageService::picture($mediaId, 'og_image');
    if (!$pic) {
        return null;
    }
    return rtrim((string) setting('general.base_url', config('app.url')), '/') . $pic['base'] . '-' . end($pic['widths']) . '.' . end($pic['formats']);
}

/** Eyebrow text: "01 / Why Malaysia" → red number + label (PLAN 4.2 eyebrow style). */
function eyebrow_html(string $text): string
{
    return preg_match('~^(\d{1,2})\s*/\s*(.+)$~u', $text, $m)
        ? '<span class="eyebrow__num">' . e($m[1]) . '</span>' . e($m[2])
        : e($text);
}

/** URL of one rendition of an image crop (smallest width ≥ $width, WebP/JPG/PNG — works in <img> everywhere). */
function media_src(?int $mediaId, string $slotOrCrop = 'free', int $width = 400): string
{
    $pic = $mediaId ? \App\Services\ImageService::picture($mediaId, $slotOrCrop) : null;
    if (!$pic) {
        return '';
    }
    $w = $pic['widths'][0];
    foreach ($pic['widths'] as $cand) {
        $w = $cand;
        if ($cand >= $width) {
            break;
        }
    }
    $fmt = in_array('webp', $pic['formats'], true) ? 'webp' : end($pic['formats']);
    return $pic['base'] . '-' . $w . '.' . $fmt;
}

/** Saved rich text for the public site: already sanitised on save; strips the "[DUMMY]" admin marker (PLAN 22.3). */
function rich(?string $html): string
{
    return trim((string) preg_replace('/\[DUMMY[^\]]*\]\s*/i', '', (string) $html));
}

/** True if saved rich text has visible words. */
function has_text(?string $html): bool
{
    return trim(html_entity_decode(strip_tags((string) $html))) !== '';
}

/** Plain public text, NOT escaped (for e(), JSON-LD, attributes): strips "[DUMMY]" and decodes entities. */
function ptx(?string $text): string
{
    return trim(html_entity_decode((string) preg_replace('/\[DUMMY[^\]]*\]\s*/i', '', (string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/** University card text: the first lines of the overview (whole words, about $len characters). */
function uni_excerpt(array $u, int $len = 165): string
{
    $raw = strip_tags(str_replace('</p>', '</p> ', (string) ($u['overview'] ?? '')));
    $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(pt($raw), ENT_QUOTES)));
    if ($text === '') {
        $text = trim(html_entity_decode(pt(strip_tags((string) ($u['card_excerpt'] ?? ''))), ENT_QUOTES));
    }
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    $cut = mb_substr($text, 0, $len);
    $cut = preg_replace('/\s+\S*$/u', '', $cut) ?? $cut;
    return rtrim($cut, " ,.;:") . '…';
}

/** Short study-level label for cards: "Diploma Programme" -> "Diploma", "PhD / Doctoral Programme" -> "PhD". */
function level_short(string $name): string
{
    $n = trim((string) preg_replace('/\s+Programme$/i', '', trim($name)));
    return str_starts_with($n, 'PhD') ? 'PhD' : $n;
}
