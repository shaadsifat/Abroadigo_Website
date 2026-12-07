<?php
/**
 * Public site layout. Page templates call:
 *   $this->layout('site/layout', ['title' => …, 'description' => …, 'noindex' => bool, 'hideCta' => bool, 'bodyClass' => …]);
 * Blocks: "head" (extra tags), "hero" (rendered before <main> content, inside main).
 */
use App\Core\Response;

$siteName = (string) setting('general.site_name', 'Abroadigo Education');
$title ??= $siteName;
$fullTitle = !empty($metaTitle) ? $metaTitle : ($title === $siteName ? $siteName . ' — Study in Malaysia from Bangladesh' : $title . ' | ' . $siteName);
$robots ??= !empty($noindex) ? 'noindex, follow' : null;
$ogImage ??= og_image_url(null);
$description ??= (string) setting('seo.default_description', '');
$canonical ??= rtrim((string) setting('general.base_url', config('app.url')), '/') . current_path();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($fullTitle) ?></title>
<?php if ($description !== ''): ?><meta name="description" content="<?= e($description) ?>"><?php endif; ?>
<?php if ($robots): ?><meta name="robots" content="<?= e($robots) ?>"><?php endif; ?>
<?php if (!$robots || !str_starts_with($robots, 'noindex')): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<meta name="theme-color" content="#093561">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e(!empty($ogTitle) ? $ogTitle : $title) ?>">
<?php if (!empty($ogDescription) || $description !== ''): ?><meta property="og:description" content="<?= e(!empty($ogDescription) ? $ogDescription : $description) ?>"><?php endif; ?>
<?php if ($ogImage): ?><meta property="og:image" content="<?= e($ogImage) ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<link rel="icon" href="/assets/brand/favicon.ico?v=2" sizes="any">
<link rel="icon" href="/assets/brand/favicon-32.png?v=2" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png?v=2">
<link rel="preload" href="/assets/fonts/PlusJakartaSans-800.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/Inter-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?= $this->block('head') ?>
<?php foreach (\App\Services\Blog::$rel as $relK => $relU): ?><link rel="<?= e($relK) ?>" href="<?= e($relU) ?>">
<?php endforeach; ?>
<link rel="alternate" type="application/rss+xml" title="<?= e((string) setting('general.site_name', 'Abroadigo Education')) ?> — Blog" href="/feed.xml">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<?php if (!empty($previewNote)): ?><div class="preview-ribbon" role="status"><?= icon('eye') ?><?= e($previewNote) ?></div><?php endif; ?>
<a class="skip-link" href="#main">Skip to content</a>
<?= $this->partial('site/partials/header') ?>
<main id="main" tabindex="-1">
<?= $this->block('content') ?>
</main>
<?= $this->partial('site/partials/footer', ['hideCta' => $hideCta ?? false]) ?>
<?= $this->partial('site/partials/drawer') ?>
<script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => $siteName,
    'url' => rtrim((string) setting('general.base_url', config('app.url')), '/') . '/',
    'logo' => url('/assets/brand/favicon-512.png'),
    'email' => (string) setting('contact.email', ''),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => (string) setting('contact.address', ''), 'addressLocality' => 'Khulna', 'addressCountry' => 'BD'],
    'sameAs' => array_values(array_filter(array_column(\App\Services\SiteData::social(), 'url'), static fn ($u) => str_starts_with($u, 'http'))),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php if (empty($code) && empty($noPopup) && empty($previewNote)): ?><?= $this->partial('site/partials/popup') ?><?php endif; ?>
</body>
</html>
