<?php
/**
 * Public site layout. Page templates call:
 *   $this->layout('site/layout', ['title' => …, 'description' => …, 'noindex' => bool, 'hideCta' => bool, 'bodyClass' => …]);
 * Blocks: "head" (extra tags), "hero" (rendered before <main> content, inside main).
 */
use App\Core\Response;

$siteName = (string) setting('general.site_name', 'Abroadigo Education');
$title ??= $siteName;
$fullTitle = $title === $siteName ? $siteName . ' — Study in Malaysia from Bangladesh' : $title . ' | ' . $siteName;
$description ??= (string) setting('seo.default_description', '');
$canonical ??= rtrim((string) setting('general.base_url', config('app.url')), '/') . current_path();
?><!DOCTYPE html>
<html lang="en" data-cursor="<?= e(asset('js/cursor.js')) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($fullTitle) ?></title>
<?php if ($description !== ''): ?><meta name="description" content="<?= e($description) ?>"><?php endif; ?>
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, follow"><?php else: ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<meta name="theme-color" content="#093561">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<?php if ($description !== ''): ?><meta property="og:description" content="<?= e($description) ?>"><?php endif; ?>
<link rel="icon" href="/assets/brand/favicon.ico" sizes="any">
<link rel="icon" href="/assets/brand/favicon-32.png" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="preload" href="/assets/fonts/PlusJakartaSans-800.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/Inter-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?= $this->block('head') ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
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
    'sameAs' => array_column(\App\Services\SiteData::social(), 'url'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</body>
</html>
