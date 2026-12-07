<?php

declare(strict_types=1);

/**
 * Minify + content-hash CSS/JS/SVG into public/assets/build/ and write
 * manifest.json (PLAN 15.2). Templates call asset('css/site.css') which
 * returns the hashed URL → served with "immutable" caching.
 *
 *   php scripts/build_assets.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$sources = [
    'admin/css/admin.css',
    'admin/js/admin.js',
    'admin/js/media.js',
    'admin/js/page-editor.js',
    'admin/js/pages.js',
    'admin/js/link-picker.js',
    'admin/js/slider-admin.js',
    'admin/js/popups-admin.js',
    'admin/js/entities-admin.js',
    'admin/js/process-admin.js',
    'admin/js/link-list.js',
    'icons/sprite.svg',
    // Public site assets are added here in Phase 2.
];
foreach (['css/*.css', 'js/*.js'] as $pattern) {
    foreach (glob(public_path('assets/' . $pattern)) ?: [] as $f) {
        $sources[] = substr($f, strlen(public_path('assets/')));
    }
}
$sources = array_values(array_unique($sources));

$buildDir = public_path('assets/build');
// Clean old build files (keep .gitkeep).
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($buildDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
    if ($f->getFilename() === '.gitkeep') {
        continue;
    }
    $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
}

function minify_css(string $css): string
{
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
    $css = (string) preg_replace('/\s+/', ' ', $css);
    $css = (string) preg_replace('/\s*([{};,>])\s*/', '$1', $css);
    $css = (string) preg_replace('/:\s+/', ':', $css);   // "a: b" → "a:b" (keeps "a :hover" selectors intact)
    $css = str_replace(';}', '}', $css);
    return trim($css);
}

function minify_js(string $js): string
{
    // Conservative: drop full-line comments and indentation; never touch strings.
    $lines = [];
    $inBlock = false;
    foreach (preg_split('/\R/', $js) as $line) {
        $t = trim($line);
        if ($inBlock) {
            if (str_contains($t, '*/')) {
                $inBlock = false;
            }
            continue;
        }
        if (str_starts_with($t, '/*')) {
            $inBlock = !str_contains($t, '*/');
            continue;
        }
        if ($t === '' || str_starts_with($t, '//')) {
            continue;
        }
        $lines[] = $t;
    }
    return implode("\n", $lines);
}

$manifest = [];
$total = ['in' => 0, 'out' => 0];
foreach ($sources as $rel) {
    $src = public_path('assets/' . $rel);
    if (!is_file($src)) {
        fwrite(STDERR, "  ! missing $rel\n");
        continue;
    }
    $content = (string) file_get_contents($src);
    $ext = pathinfo($rel, PATHINFO_EXTENSION);
    $out = match ($ext) {
        'css'   => minify_css($content),
        'js'    => minify_js($content),
        'svg'   => (string) preg_replace('/>\s+</', '><', $content),
        default => $content,
    };
    $hash = substr(hash('sha256', $out), 0, 10);
    $hashed = preg_replace('/\.' . $ext . '$/', ".$hash.$ext", $rel);
    $dest = $buildDir . '/' . $hashed;
    if (!is_dir(dirname($dest))) {
        mkdir(dirname($dest), 0775, true);
    }
    file_put_contents($dest, $out);
    $manifest[$rel] = $hashed;
    $total['in'] += strlen($content);
    $total['out'] += strlen($out);
    printf("  %-28s %7s → %7s (gzip %s)\n", $rel, number_format(strlen($content)), number_format(strlen($out)), number_format(strlen(gzencode($out, 9))));
}

file_put_contents($buildDir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
printf("Built %d files: %s → %s bytes. Manifest written.\n", count($manifest), number_format($total['in']), number_format($total['out']));
