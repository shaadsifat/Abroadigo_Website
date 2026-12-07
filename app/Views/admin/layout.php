<?php
/**
 * Admin shell (PLAN 10.1): white sidebar, top bar, page header with help drawer,
 * toasts, Ctrl/Cmd+K command palette, phone bottom navigation.
 *
 * Variables a screen passes via $this->layout('admin/layout', [...]):
 *   title, description, active (nav key), crumbs (array of [label, url|null])
 * Blocks: content, actions (header buttons), help (help drawer body)
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

$user = Auth::user();
$nav = require base_path('app/config/admin_nav.php');
$active = $active ?? '';
$title = $title ?? 'Admin';
$crumbs = $crumbs ?? [];
$initials = implode('', array_map(static fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice(explode(' ', trim((string) ($user['name'] ?? 'A'))), 0, 2)));
$roleLabel = ['super_admin' => 'Super admin', 'editor' => 'Editor', 'counsellor' => 'Counsellor'][$user['role'] ?? ''] ?? '';
$palette = [];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
<meta name="admin-base" content="<?= e(admin_url()) ?>">
<meta name="theme-color" content="#ffffff">
<title><?= e($title) ?> · Abroadigo Admin</title>
<link rel="icon" href="/assets/brand/favicon-32.png" sizes="32x32">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="preload" href="/assets/fonts/Inter-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/Inter-600.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('admin/css/admin.css')) ?>">
<?= $this->block('head') ?>
<script nonce="<?= e(\App\Core\Response::nonce()) ?>">try{if(localStorage.getItem('adm.rail')==='1')document.documentElement.classList.add('is-rail')}catch(e){}</script>
</head>
<body class="adm">
<a class="skip-link" href="#main">Skip to content</a>

<div class="adm-shell">
  <!-- Sidebar -->
  <aside class="adm-side" id="adm-side" aria-label="Admin navigation">
    <div class="adm-side__head">
      <a class="adm-brand" href="<?= e(admin_url()) ?>" aria-label="Abroadigo admin home">
        <img class="adm-brand__full" src="/assets/brand/abroadigo-logo-horizontal.png" alt="Abroadigo Education" width="150" height="35">
        <img class="adm-brand__mark" src="/assets/brand/abroadigo-mark.png" alt="" width="32" height="25">
      </a>
      <button class="adm-iconbtn adm-side__close" type="button" data-close-side aria-label="Close menu"><?= icon('x') ?></button>
    </div>

    <nav class="adm-nav">
      <?php foreach ($nav as $section):
          $items = array_filter($section['items'], static fn ($i) => in_array($user['role'] ?? '', $i['roles'], true));
          if (!$items) { continue; } ?>
        <?php if ($section['title']): ?><p class="adm-nav__title"><?= e($section['title']) ?></p><?php endif; ?>
        <ul class="adm-nav__list">
          <?php foreach ($items as $item):
              $palette[] = ['label' => $item['label'], 'url' => admin_url($item['path']), 'icon' => $item['icon'], 'group' => $section['title'] ?? 'General'];
              $isActive = $active === $item['key']; ?>
            <li>
              <a class="adm-nav__link<?= $isActive ? ' is-active' : '' ?>" href="<?= e(admin_url($item['path'])) ?>"<?= $isActive ? ' aria-current="page"' : '' ?> data-tip="<?= e($item['label']) ?>">
                <?= icon($item['icon'], 'icon adm-nav__icon') ?>
                <span class="adm-nav__label"><?= e($item['label']) ?></span>
                <?php if (isset($item['phase'])): ?><span class="adm-nav__soon" title="Built in phase <?= (int) $item['phase'] ?>">Soon</span><?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </nav>

    <div class="adm-side__foot">
      <button class="adm-railbtn" type="button" data-toggle-rail aria-label="Collapse sidebar" aria-pressed="false">
        <?= icon('panel-left-close', 'icon adm-railbtn__close') ?><?= icon('panel-left-open', 'icon adm-railbtn__open') ?>
        <span class="adm-nav__label">Collapse</span>
      </button>
    </div>
  </aside>
  <div class="adm-backdrop" data-close-side hidden></div>

  <!-- Main column -->
  <div class="adm-main">
    <header class="adm-top">
      <button class="adm-iconbtn adm-top__menu" type="button" data-open-side aria-controls="adm-side" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>

      <nav class="adm-crumbs" aria-label="Breadcrumb">
        <ol>
          <li><a href="<?= e(admin_url()) ?>">Admin</a></li>
          <?php foreach ($crumbs as [$label, $href]): ?>
            <li><?= icon('chevron-right', 'icon adm-crumbs__sep') ?><?php if ($href): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif; ?></li>
          <?php endforeach; ?>
        </ol>
      </nav>

      <div class="adm-top__right">
        <button class="adm-search" type="button" data-open-palette aria-label="Search admin (Ctrl+K)">
          <?= icon('search') ?><span>Search…</span><kbd>Ctrl K</kbd>
        </button>
        <a class="adm-iconbtn" href="/" target="_blank" rel="noopener" data-tip="View site" aria-label="View site (opens in a new tab)"><?= icon('external-link') ?></a>
        <?php $newLeads = (int) (\App\Core\DB::value("SELECT COUNT(*) FROM leads WHERE status = 'new'") ?? 0); ?>
        <a class="adm-iconbtn adm-bell" href="<?= e(admin_url('leads?status=new')) ?>" data-tip="New leads" aria-label="<?= $newLeads ?> new leads"><?= icon('bell') ?><?php if ($newLeads): ?><span class="adm-bell__n"><?= $newLeads > 99 ? '99+' : $newLeads ?></span><?php endif; ?></a>

        <div class="adm-menu" data-menu>
          <button class="adm-avatar-btn" type="button" aria-haspopup="true" aria-expanded="false" data-menu-btn>
            <span class="adm-avatar" aria-hidden="true"><?= e($initials) ?></span>
            <span class="adm-avatar-btn__text"><strong><?= e($user['name'] ?? '') ?></strong><small><?= e($roleLabel) ?></small></span>
            <?= icon('chevron-down', 'icon adm-avatar-btn__chev') ?>
          </button>
          <div class="adm-menu__panel" role="menu" hidden>
            <div class="adm-menu__head">
              <strong><?= e($user['name'] ?? '') ?></strong>
              <span><?= e($user['email'] ?? '') ?></span>
            </div>
            <a role="menuitem" href="<?= e(admin_url('account')) ?>"><?= icon('user-cog') ?>My account &amp; password</a>
            <a role="menuitem" href="/" target="_blank" rel="noopener"><?= icon('globe') ?>View website</a>
            <?php if (Auth::hasRole('super_admin')): ?>
              <a role="menuitem" href="<?= e(admin_url('settings')) ?>"><?= icon('settings') ?>Settings</a>
              <a role="menuitem" href="<?= e(admin_url('system')) ?>"><?= icon('heart-pulse') ?>System health</a>
            <?php endif; ?>
            <form method="post" action="<?= e(admin_url('logout')) ?>">
              <?= csrf_field() ?>
              <button role="menuitem" type="submit" class="is-danger"><?= icon('log-out') ?>Sign out</button>
            </form>
          </div>
        </div>
      </div>
    </header>

    <main class="adm-content" id="main" tabindex="-1">
      <div class="adm-pagehead">
        <div class="adm-pagehead__text">
          <h1><?= e($title) ?></h1>
          <?php if (!empty($description)): ?><p><?= e($description) ?></p><?php endif; ?>
        </div>
        <div class="adm-pagehead__actions">
          <?= $this->block('actions') ?>
          <?php if ($this->block('help') !== ''): ?>
            <button class="btn btn--ghost btn--icon-only" type="button" data-open-help aria-controls="adm-help" aria-label="Help for this screen" data-tip="Help">
              <?= icon('circle-help') ?>
            </button>
          <?php endif; ?>
        </div>
      </div>

      <?= $this->block('content') ?>
    </main>
  </div>
</div>

<!-- Help drawer -->
<?php if ($this->block('help') !== ''): ?>
<aside class="adm-drawer" id="adm-help" aria-labelledby="adm-help-title" aria-hidden="true" tabindex="-1">
  <div class="adm-drawer__head">
    <span class="adm-drawer__icon"><?= icon('circle-help') ?></span>
    <h2 id="adm-help-title">Help · <?= e($title) ?></h2>
    <button class="adm-iconbtn" type="button" data-close-help aria-label="Close help"><?= icon('x') ?></button>
  </div>
  <div class="adm-drawer__body prose"><?= $this->block('help') ?></div>
</aside>
<div class="adm-drawer-backdrop" data-close-help hidden></div>
<?php endif; ?>

<!-- Command palette (Ctrl/Cmd + K) -->
<div class="adm-palette" id="adm-palette" role="dialog" aria-modal="true" aria-label="Search admin" hidden>
  <div class="adm-palette__box">
    <div class="adm-palette__input">
      <?= icon('search') ?>
      <input type="search" placeholder="Jump to a screen…" aria-label="Search screens" autocomplete="off" data-palette-input>
      <kbd>Esc</kbd>
    </div>
    <ul class="adm-palette__list" role="listbox" data-palette-list></ul>
    <p class="adm-palette__empty" hidden>No screens match. Try “settings” or “leads”.</p>
  </div>
</div>
<script type="application/json" id="adm-palette-data"><?= json_encode($palette, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>

<!-- Mobile bottom navigation (PLAN 20.2) -->
<nav class="adm-bottomnav" aria-label="Quick navigation">
  <a href="<?= e(admin_url()) ?>"<?= $active === 'dashboard' ? ' class="is-active" aria-current="page"' : '' ?>><?= icon('layout-dashboard') ?><span>Dashboard</span></a>
  <a href="<?= e(admin_url('leads')) ?>"<?= $active === 'leads' ? ' class="is-active" aria-current="page"' : '' ?>><?= icon('inbox') ?><span>Leads</span></a>
  <?php if (Auth::hasRole('super_admin', 'editor')): ?>
  <a href="<?= e(admin_url('pages')) ?>"<?= in_array($active, ['pages', 'universities', 'blog', 'notices'], true) ? ' class="is-active"' : '' ?>><?= icon('files') ?><span>Content</span></a>
  <?php endif; ?>
  <button type="button" data-open-side><?= icon('ellipsis') ?><span>More</span></button>
</nav>

<!-- Toasts -->
<div class="adm-toasts" id="adm-toasts" aria-live="polite" aria-atomic="false"></div>
<script type="application/json" id="adm-flashes"><?= json_encode(Session::flashes(), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<script src="/assets/admin/vendor/jquery-3.7.1.min.js"></script>
<script src="<?= e(asset('admin/js/admin.js')) ?>"></script>
<?= $this->block('scripts') ?>
</body>
</html>
