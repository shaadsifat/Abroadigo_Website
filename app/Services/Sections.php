<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\View;

/**
 * Section registry access + validation + public rendering (PLAN 9, 10.4).
 * One registry (app/config/sections.php) drives the admin form, the server
 * validation and the public templates.
 */
final class Sections
{
    public const BACKGROUNDS = ['white' => 'White', 'soft' => 'Soft grey', 'navy' => 'Navy'];
    public const BUTTON_STYLES = ['primary' => 'Red (main action)', 'secondary' => 'Outline', 'whatsapp' => 'WhatsApp green', 'link' => 'Text link'];

    private static ?array $config = null;
    private static ?array $rules = null;
    private static ?array $icons = null;

    public static function config(): array
    {
        return self::$config ??= require base_path('app/config/sections.php');
    }

    public static function rules(): array
    {
        return self::$rules ??= require base_path('app/config/field_rules.php');
    }

    public static function types(): array
    {
        return self::config()['types'];
    }

    public static function type(string $type): ?array
    {
        return self::types()[$type] ?? null;
    }

    public static function templates(): array
    {
        return self::config()['templates'];
    }

    /** @return string[] section types allowed for a page template */
    public static function allowed(string $template): array
    {
        return self::templates()[$template]['types'] ?? self::templates()['generic-sections']['types'];
    }

    /** Icon ids available in the picker (Lucide line icons in the sprite). */
    public static function icons(): array
    {
        if (self::$icons === null) {
            $svg = (string) @file_get_contents(public_path('assets/icons/sprite.svg'));
            preg_match_all('/id="i-([a-z0-9\-]+)"/', $svg, $m);
            $skip = ['facebook', 'instagram', 'youtube', 'linkedin', 'twitter', 'panel-left-close', 'panel-left-open', 'log-out', 'loader-circle', 'grip-vertical', 'chevrons-up-down', 'ellipsis', 'ellipsis-vertical', 'x'];
            self::$icons = array_values(array_diff($m[1], $skip));
        }
        return self::$icons;
    }

    // ------------------------------------------------------------------ defaults

    public static function defaults(string $type): array
    {
        $def = self::type($type);
        return $def ? self::fieldDefaults($def['fields']) : [];
    }

    private static function fieldDefaults(array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            $out[$f['key']] = match ($f['type']) {
                'repeater', 'checks' => [],
                'toggle'   => (bool) ($f['default'] ?? false),
                'select'   => (string) ($f['default'] ?? array_key_first($f['options'])),
                'image'    => null,
                'link'     => self::emptyLink(),
                'button'   => ['label' => '', 'link' => self::emptyLink(), 'style' => 'primary'],
                default    => (string) ($f['default'] ?? ''),
            };
        }
        return $out;
    }

    public static function emptyLink(): array
    {
        return ['type' => 'none', 'page' => null, 'path' => '', 'url' => '', 'text' => '', 'new_tab' => false];
    }

    // ------------------------------------------------------------------ validation

    /**
     * Clean one section's data against the registry. Returns [data, errors, warnings];
     * errors (hard limits) block saving, warnings (recommended ranges, min items) never do.
     *
     * @return array{0: array, 1: array<string,string>, 2: array<string,string>}
     */
    public static function clean(string $type, mixed $data): array
    {
        $def = self::type($type);
        if (!$def) {
            return [[], ['' => 'Unknown section type.'], []];
        }
        $errors = [];
        $warnings = [];
        $clean = self::cleanFields($def['fields'], is_array($data) ? $data : [], '', $errors, $warnings);
        return [$clean, $errors, $warnings];
    }

    private static function cleanFields(array $fields, array $data, string $prefix, array &$errors, array &$warnings): array
    {
        $rules = self::rules();
        $out = [];
        foreach ($fields as $f) {
            $key = $f['key'];
            $path = $prefix . $key;
            $raw = $data[$key] ?? null;
            $rule = isset($f['rule']) ? ($rules[$f['rule']] ?? null) : null;

            switch ($f['type']) {
                case 'text':
                case 'textarea':
                    $v = is_scalar($raw) ? trim(str_replace("\r\n", "\n", (string) $raw)) : '';
                    if ($f['type'] === 'text') {
                        $v = preg_replace('/\s+/u', ' ', $v) ?? '';
                    }
                    $max = $rule['max'] ?? 2000;
                    if (mb_strlen($v) > $max) {
                        $errors[$path] = "Keep this under $max characters (now " . mb_strlen($v) . ').';
                    }
                    if (!empty($f['required']) && $v === '') {
                        $warnings[$path] = 'This should not be empty.';
                    }
                    $out[$key] = $v;
                    break;

                case 'richtext':
                    $v = HtmlSanitizer::clean(is_string($raw) ? $raw : '');
                    $words = HtmlSanitizer::words($v);
                    if (!empty($rule['max_words']) && $words > $rule['max_words']) {
                        $warnings[$path] = "Longer than the recommended maximum of {$rule['max_words']} words.";
                    }
                    $out[$key] = $v;
                    break;

                case 'image':
                    $id = is_numeric($raw) ? (int) $raw : 0;
                    if ($id && !DB::value('SELECT id FROM media WHERE id = ?', [$id])) {
                        $errors[$path] = 'This image was deleted from the media library. Choose another.';
                        $id = 0;
                    }
                    $out[$key] = $id ?: null;
                    break;

                case 'icon':
                    $v = is_string($raw) ? $raw : '';
                    $out[$key] = in_array($v, self::icons(), true) ? $v : '';
                    break;

                case 'link':
                    $out[$key] = self::cleanLink($raw, $path, $errors);
                    break;

                case 'button':
                    $b = is_array($raw) ? $raw : [];
                    $label = trim(preg_replace('/\s+/u', ' ', (string) ($b['label'] ?? '')) ?? '');
                    $bmax = $rules['button_label']['max'] ?? 28;
                    if (mb_strlen($label) > $bmax) {
                        $errors[$path . '.label'] = "Button labels must stay under $bmax characters.";
                    }
                    $link = self::cleanLink($b['link'] ?? null, $path . '.link', $errors);
                    if ($label !== '' && $link['type'] === 'none') {
                        $warnings[$path] = 'This button has no link, so it will not be shown.';
                    }
                    $style = (string) ($b['style'] ?? 'primary');
                    $out[$key] = ['label' => $label, 'link' => $link, 'style' => isset(self::BUTTON_STYLES[$style]) ? $style : 'primary'];
                    break;

                case 'repeater':
                    $items = is_array($raw) ? array_values(array_filter($raw, 'is_array')) : [];
                    $max = (int) ($f['max'] ?? 50);
                    if (count($items) > $max) {
                        $errors[$path] = "At most $max items. Remove " . (count($items) - $max) . '.';
                        $items = array_slice($items, 0, $max);
                    }
                    if (count($items) < (int) ($f['min'] ?? 0) && count($items) > 0) {
                        $warnings[$path] = 'Recommended: at least ' . (int) $f['min'] . ' items.';
                    }
                    $out[$key] = [];
                    foreach ($items as $i => $item) {
                        $out[$key][] = self::cleanFields($f['fields'], $item, "$path.$i.", $errors, $warnings);
                    }
                    break;

                case 'toggle':
                    $out[$key] = filter_var($raw, FILTER_VALIDATE_BOOLEAN);
                    break;

                case 'checks':
                    $vals = is_array($raw) ? array_map('strval', $raw) : [];
                    $out[$key] = array_values(array_filter(array_unique($vals), static fn ($v) => array_key_exists($v, $f['options'])));
                    break;

                case 'datetime':
                    $v = EntityService::parseDateTime(is_scalar($raw) ? (string) $raw : '');
                    if ($v === null) {
                        $errors[$path] = 'Pick a date and time (or leave it empty).';
                        $v = '';
                    }
                    $out[$key] = $v;
                    break;

                case 'file':
                    $id = is_numeric($raw) ? (int) $raw : 0;
                    if ($id && !DB::value('SELECT id FROM files WHERE id = ?', [$id])) {
                        $errors[$path] = 'This file was deleted. Upload it again.';
                        $id = 0;
                    }
                    $out[$key] = $id ?: null;
                    break;

                case 'select':
                    $v = is_scalar($raw) ? (string) $raw : '';
                    $out[$key] = array_key_exists($v, $f['options']) ? $v : (string) ($f['default'] ?? array_key_first($f['options']));
                    break;
            }
        }
        return $out;
    }

    /**
     * Clean a free list of field definitions (entity editors: universities, levels, fields).
     * @return array{0: array, 1: array<string,string>, 2: array<string,string>} [data, errors, warnings] — paths prefixed with $prefix
     */
    public static function cleanSet(array $fields, array $data, string $prefix = ''): array
    {
        $errors = [];
        $warnings = [];
        $out = self::cleanFields($fields, $data, $prefix, $errors, $warnings);
        return [$out, $errors, $warnings];
    }

    /** Public wrapper: validate a link-picker value (used by Home Slider and Popups). Returns [link, error|null]. */
    public static function validLink(mixed $raw): array
    {
        $errors = [];
        $l = self::cleanLink($raw, 'link', $errors);
        return [$l, $errors['link'] ?? null];
    }

    /** Internal link targets for the link picker, grouped. */
    public static function linkTargets(): array
    {
        $groups = ['Pages' => []];
        foreach (DB::all('SELECT id, slug, title FROM pages ORDER BY slug = \'\' DESC, title') as $p) {
            $groups['Pages']['page:' . $p['id']] = $p['title'] . '  (/' . $p['slug'] . ')';
        }
        foreach (SiteData::universities() as $u) {
            $groups['Universities']['path:/universities/' . $u['slug']] = $u['name'];
        }
        foreach (SiteData::levels() as $l) {
            $groups['Study levels']['path:/study-levels/' . $l['slug']] = $l['name'] ?? $l['title'] ?? $l['slug'];
        }
        foreach (SiteData::fields() as $f) {
            $groups['Fields of study']['path:/fields-of-study/' . $f['slug']] = $f['name'] ?? $f['title'] ?? $f['slug'];
        }
        foreach (SiteData::services() as $s) {
            $groups['Services']['path:/services/' . $s['slug']] = $s['title'] ?? $s['slug'];
        }
        return $groups;
    }

    private static function cleanLink(mixed $raw, string $path, array &$errors): array
    {
        $l = is_array($raw) ? $raw : [];
        $type = in_array($l['type'] ?? '', ['none', 'page', 'path', 'url', 'wa'], true) ? $l['type'] : 'none';
        $out = self::emptyLink();
        $out['type'] = $type;
        $out['new_tab'] = !empty($l['new_tab']);
        switch ($type) {
            case 'page':
                $id = (int) ($l['page'] ?? 0);
                if (!$id || !DB::value('SELECT id FROM pages WHERE id = ?', [$id])) {
                    $errors[$path] = 'Choose a page to link to.';
                }
                $out['page'] = $id ?: null;
                break;
            case 'path':
                $p = (string) ($l['path'] ?? '');
                if (!preg_match('#^/[a-z0-9/\-]*(\#[a-z0-9\-]+)?$#', $p)) {
                    $errors[$path] = 'Choose a page from the list.';
                }
                $out['path'] = $p;
                break;
            case 'url':
                $u = trim((string) ($l['url'] ?? ''));
                if ($u === '' || !HtmlSanitizer::safeHref($u) || str_starts_with($u, 'mailto:')) {
                    $errors[$path] = 'Enter a full web address starting with https://, or a path starting with /.';
                } elseif (preg_match('#^tel:#i', $u)) {
                    $errors[$path] = 'Phone links are not used on this site — choose WhatsApp instead.';
                }
                $out['url'] = mb_substr($u, 0, 500);
                break;
            case 'wa':
                $out['text'] = mb_substr(trim((string) ($l['text'] ?? '')), 0, 200);
                $out['new_tab'] = true;
                break;
        }
        return $out;
    }

    // ------------------------------------------------------------------ helpers for SEO / usage / previews

    /** Every media id used by a section, keyed by field path (for media_usage). */
    public static function media(string $type, array $data): array
    {
        $def = self::type($type);
        $out = [];
        if ($def) {
            self::collectMedia($def['fields'], $data, '', $out);
        }
        if (!empty($data['body'])) {
            preg_match_all('/data-media-id="(\d+)"/', (string) $data['body'], $m);
            foreach ($m[1] as $i => $id) {
                $out["body.img$i"] = (int) $id;
            }
        }
        return $out;
    }

    private static function collectMedia(array $fields, array $data, string $prefix, array &$out): void
    {
        foreach ($fields as $f) {
            $v = $data[$f['key']] ?? null;
            if ($f['type'] === 'image' && $v) {
                $out[$prefix . $f['key']] = (int) $v;
            } elseif ($f['type'] === 'repeater' && is_array($v)) {
                foreach ($v as $i => $item) {
                    self::collectMedia($f['fields'], (array) $item, $prefix . $f['key'] . ".$i.", $out);
                }
            }
        }
    }

    // ------------------------------------------------------------------ public rendering

    /** Resolve a link value to [href, newTab] or null when empty/broken. */
    public static function href(?array $link): ?array
    {
        if (!$link) {
            return null;
        }
        switch ($link['type'] ?? 'none') {
            case 'page':
                $slug = DB::value("SELECT slug FROM pages WHERE id = ? AND status = 'published'", [(int) $link['page']]);
                return $slug === null ? null : ['/' . $slug, !empty($link['new_tab'])];
            case 'path':
                return $link['path'] !== '' ? [$link['path'], !empty($link['new_tab'])] : null;
            case 'url':
                return $link['url'] !== '' ? [$link['url'], !empty($link['new_tab'])] : null;
            case 'wa':
                return [wa_link($link['text'] !== '' ? $link['text'] : wa_msg()), true];
        }
        return null;
    }

    /** Render a button value as HTML ('' when it has no label or link). */
    public static function button(?array $b, string $extra = ''): string
    {
        if (!$b || ($b['label'] ?? '') === '') {
            return '';
        }
        $href = self::href($b['link'] ?? null);
        if (!$href) {
            return '';
        }
        [$url, $blank] = $href;
        $isWa = ($b['link']['type'] ?? '') === 'wa';
        $attrs = $blank ? ' target="_blank" rel="noopener"' : '';
        $attrs .= $isWa ? ' data-wa' : '';
        $label = e($b['label']);
        return match ($b['style']) {
            'link'      => sprintf('<a class="link-arrow %s" href="%s"%s>%s %s</a>', e($extra), e($url), $attrs, $label, icon('arrow-right')),
            'whatsapp'  => sprintf('<a class="btn btn-whatsapp %s" href="%s"%s><span class="wa-dot">%s</span>%s</a>', e($extra), e($url), $attrs, brand_icon('whatsapp'), $label),
            'secondary' => sprintf('<a class="btn btn-secondary %s" href="%s"%s>%s</a>', e($extra), e($url), $attrs, $label),
            default     => sprintf('<a class="btn btn-primary %s" href="%s"%s>%s%s</a>', e($extra), e($url), $attrs, $label, $isWa ? '' : icon('arrow-right', 'icon btn__arrow')),
        };
    }

    /**
     * Render a list of sections for the public site.
     * @param array $sections rows: type, data, background, anchor, visible
     */
    public static function render(array $sections, bool $preview = false, array $context = []): string
    {
        $html = '';
        foreach ($sections as $i => $s) {
            if (empty($s['visible'])) {
                continue;
            }
            $def = self::type($s['type']);
            if (!$def) {
                continue;
            }
            $view = 'site/sections/' . $s['type'];
            $ready = empty($def['phase']) && is_file(base_path("app/Views/$view.php"));
            if (!$ready) {
                if ($preview) {
                    $html .= View::render('site/sections/_pending', ['def' => $def, 's' => $s]);
                }
                continue;
            }
            $data = array_replace(self::defaults($s['type']), (array) $s['data']);
            // The "[DUMMY]" admin marker never reaches the public page (PLAN 22.3).
            array_walk_recursive($data, static function (&$v): void {
                if (is_string($v) && stripos($v, '[DUMMY') !== false) {
                    $v = trim((string) preg_replace('/\[DUMMY[^\]]*\]\s*/i', '', $v));
                }
            });
            $html .= View::render($view, [
                'd' => $data, 'bg' => $s['background'] ?? 'white', 'anchor' => $s['anchor'] ?? '',
                'index' => $i, 'context' => $context,
            ]);
        }
        return $html;
    }
}
