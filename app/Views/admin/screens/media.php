<?php
use App\Core\Auth;
use App\Services\ImageService;

$this->layout('admin/layout', [
    'title'       => 'Media Library',
    'description' => 'Every image on the website. Upload once — the site serves fast AVIF and WebP in the right size for each screen.',
    'active'      => 'media',
    'crumbs'      => [['Media Library', null]],
]);
$maxMb = (int) config('media.max_upload_mb', 10);
?>
<?php $this->start('head'); ?>
<link rel="stylesheet" href="/assets/admin/vendor/cropper.min.css">
<?php $this->stop(); ?>

<?php $this->start('actions'); ?>
  <?php if (Auth::hasRole('super_admin')): ?>
    <button class="btn btn--secondary" type="button" id="md-regen"><?= icon('refresh-cw') ?>Regenerate variants</button>
  <?php endif; ?>
  <button class="btn btn--primary" type="button" data-md-browse><?= icon('upload') ?>Upload images</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p><b>Upload any common format</b> — JPG, PNG, WEBP, AVIF or GIF, up to <?= $maxMb ?> MB each. SVG is not accepted for security reasons.</p>
  <p>The website never shows your original file. It makes small, fast copies (AVIF with a WebP fallback) in several widths, so phones download small images and big screens get sharp ones. Your original is kept privately so new sizes can be made later.</p>
  <h3>Alt text</h3>
  <p>Describe what the image shows in one sentence, e.g. “Three students walking on a university campus in Kuala Lumpur”. Screen readers read it aloud and Google uses it. Images marked <b>“No alt”</b> still need one.</p>
  <h3>Focal point</h3>
  <p>Click the main face or subject in the preview. When a page crops the image for small screens, it keeps this point visible — so heads and faces are never cut off.</p>
  <h3>Low resolution</h3>
  <p>Images under <?= ImageService::LOW_RES_WIDTH ?> px wide are marked <b>Low-res</b>. They can be used in small places, but large slots (like the home slider) need bigger photos.</p>
  <h3>Deleting</h3>
  <p>An image that is used on the website cannot be deleted. The details panel shows where it is used.</p>
<?php $this->stop(); ?>

<div class="md" id="md" data-endpoint="<?= e(admin_url('media')) ?>" data-max="<?= $maxMb * 1048576 ?>">
  <section class="md-drop" data-md-drop>
    <input type="file" id="md-file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" multiple hidden>
    <div class="md-drop__art" aria-hidden="true"><?= icon('upload') ?></div>
    <p class="md-drop__title">Drop images here or <button type="button" class="link" data-md-browse>browse your computer</button></p>
    <p class="md-drop__meta">JPG, PNG, WEBP, AVIF, GIF · up to <?= $maxMb ?> MB each · shown on the site as AVIF (WebP fallback)</p>
    <ul class="md-queue" id="md-queue" aria-live="polite"></ul>
  </section>

  <section class="card card--flush">
    <div class="toolbar">
      <label class="toolbar__search">
        <?= icon('search') ?><span class="sr-only">Search images</span>
        <input class="input" type="search" id="md-q" placeholder="Search name or alt text…">
      </label>
      <div class="select toolbar__select">
        <select class="input" id="md-folder" aria-label="Folder">
          <option value="">All folders</option>
          <?php foreach ($folders as $f): ?><option><?= e($f) ?></option><?php endforeach; ?>
        </select><?= icon('chevron-down', 'icon select__icon') ?>
      </div>
      <div class="select toolbar__select">
        <select class="input" id="md-filter" aria-label="Show">
          <option value="">All images (<?= $counts['all'] ?>)</option>
          <option value="unused">Not used yet (<?= $counts['unused'] ?>)</option>
          <option value="used">Used on the site</option>
          <option value="noalt">Missing alt text (<?= $counts['noalt'] ?>)</option>
          <option value="lowres">Low resolution</option>
        </select><?= icon('chevron-down', 'icon select__icon') ?>
      </div>
      <div class="md-view" role="group" aria-label="View">
        <button type="button" class="adm-iconbtn is-on" data-md-view="grid" aria-pressed="true" title="Grid"><?= icon('layout-grid') ?></button>
        <button type="button" class="adm-iconbtn" data-md-view="list" aria-pressed="false" title="List"><?= icon('list') ?></button>
      </div>
    </div>
    <div class="md-grid" id="md-grid" data-view="grid" aria-live="polite"></div>
    <div class="md-more"><button class="btn btn--secondary" type="button" id="md-more" hidden>Load more</button></div>
  </section>
</div>

<!-- Details panel -->
<div class="adm-drawer-backdrop md-panel-backdrop" id="md-panel-backdrop" hidden></div>
<aside class="md-panel" id="md-panel" aria-labelledby="md-panel-title" hidden>
  <div class="md-panel__head">
    <h2 id="md-panel-title">Image details</h2>
    <button class="adm-iconbtn" type="button" data-md-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <div class="md-panel__body" id="md-panel-body"></div>
</aside>

<template id="md-skeleton">
  <div class="md-tile md-tile--skel"><div class="md-tile__img"></div><div class="md-tile__meta"><span></span><span></span></div></div>
</template>

<?= $this->partial('admin/partials/media-modal') ?>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/cropper.min.js"></script>
<script src="<?= e(asset('admin/js/media.js')) ?>"></script>
<?php $this->stop(); ?>
