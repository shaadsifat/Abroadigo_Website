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
