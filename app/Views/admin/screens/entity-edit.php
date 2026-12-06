<?php
/**
 * Entity editor (PLAN 10.5 universities; levels; fields). Same building blocks as the page
 * editor: tabs, field components with (i) tooltips + counters, SEO panel, autosave,
 * revisions and preview — page-editor.js runs in "entity" mode (CFG.entity).
 * Vars: $def, $row, $state, $lastEdit, $revisionCount, $links
 */
use App\Services\EntityService;

$p = $state['page'];
$seo = $state['seo'];
$title = (string) $p[$def['title_key']];
$baseUrl = rtrim((string) setting('general.base_url', config('app.url')), '/');
$url = EntityService::url($def, $row);
$isUni = $def['type'] === 'university';
$this->layout('admin/layout', [
    'title'       => $title,
    'description' => null,
    'active'      => $def['nav'],
    'crumbs'      => [[$def['plural'], admin_url($def['admin'])], [$title, null]],
]);
$defaultOg = (int) setting('seo.og_default_image', 0);
$defaultOgPic = $defaultOg ? \App\Services\ImageService::picture($defaultOg, 'og_image') : null;
$titlePattern = (string) setting('seo.title_pattern', '{page} | Abroadigo Education');
$cfg = [
    'id' => (int) $row['id'], 'entity' => $def['type'], 'endpoint' => admin_url($def['admin'] . '/' . $row['id']), 'updated' => $row['updated_at'],
    'draftKey' => 'abg-' . $def['type'] . '-draft-' . $row['id'], 'titleKey' => $def['title_key'], 'imageKey' => $def['image_key'],
    'prefix' => $def['public'], 'system' => false, 'isHome' => false,
    'site' => (string) setting('general.site_name', 'Abroadigo Education'),
    'host' => preg_replace('#^https?://#', '', $baseUrl),
    'titlePattern' => $titlePattern,
    'defaultDescription' => (string) setting('seo.default_description', ''),
    'defaultOg' => $defaultOgPic ? $defaultOgPic['base'] . '-' . end($defaultOgPic['widths']) . '.' . end($defaultOgPic['formats']) : null,
    'minWords' => $def['min_words'], 'h1Types' => [],
    'levels' => array_column(\App\Core\DB::all('SELECT id, name, slug FROM programme_levels ORDER BY sort_order'), null, 'id'),
    'fields' => array_column(\App\Core\DB::all('SELECT id, name, slug FROM study_fields ORDER BY sort_order'), null, 'id'),
];
$statusLabels = $def['status'] === 'status' ? ['draft' => 'Draft (hidden)', 'published' => 'Published'] : ['draft' => 'Hidden', 'published' => 'Visible on the site'];
?>
<?php $this->start('head'); ?>
<link rel="stylesheet" href="/assets/admin/vendor/cropper.min.css">
<link rel="stylesheet" href="/assets/admin/vendor/quill.snow.css">
<?php $this->stop(); ?>

<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="<?= e($url) ?>" target="_blank" rel="noopener" data-pe-live><?= icon('external-link') ?><span class="hide-sm">View live</span></a>
  <button class="btn btn--secondary" type="button" data-pe-preview><?= icon('eye') ?>Preview</button>
  <button class="btn btn--primary" type="button" data-pe-save><?= icon('save') ?>Save</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <?php if ($isUni): ?>
    <p>Everything on the university’s landing page is edited here, tab by tab. <b>Empty blocks are hidden</b> on the site, so leave a field empty rather than guessing.</p>
    <h3>Facts only</h3>
    <p>Never type fees, rankings, scholarship amounts or intake dates you have not confirmed with the university. Use the fee note and the WhatsApp button instead.</p>
    <h3>Logo and photos</h3>
    <p>University logos are trademarks — upload one only with the university’s permission. Until then a monogram badge (e.g. “MMU”) is shown. Use your own or licensed photos, never ones copied from the university’s website.</p>
    <h3>Programmes</h3>
    <p>Add programmes one by one or import a CSV file. Visitors can filter the table by level and field.</p>
  <?php else: ?>
    <p>This is the <b><?= e(strtolower($def['label'])) ?></b> page and the card shown in lists. Empty blocks are hidden on the site.</p>
    <h3>Universities on this page</h3>
    <p>The list of universities is automatic: tick this <?= e(strtolower($def['label'])) ?> on each university’s <b>Basic</b> tab.</p>
  <?php endif; ?>
  <h3>Saving</h3>
  <p>Press <kbd>Ctrl</kbd> + <kbd>S</kbd> to save. Unsaved work is kept on this device every 20 seconds, and every save keeps the previous version under <b>Revisions</b>.</p>
<?php $this->stop(); ?>

<script type="application/json" id="pe-config"><?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>

<div class="pe pe--entity" id="pe">
  <div class="pe__main">
    <div class="pe-draft" id="pe-draft" role="status" hidden>
      <span class="pe-draft__icon"><?= icon('rotate-ccw') ?></span>
      <p><b>Unsaved changes found on this device</b> <span data-pe-draft-when></span>. Restore them?</p>
      <div class="pe-draft__btns"><button class="btn btn--primary btn--sm" type="button" data-pe-draft-restore>Restore</button><button class="btn btn--ghost btn--sm" type="button" data-pe-draft-discard>Discard</button></div>
    </div>

    <div class="pe-tabs pe-tabs--scroll" role="tablist" aria-label="<?= e($def['label']) ?> editor">
      <?php $i = 0; foreach ($def['tabs'] as $key => $tab): ?>
        <button class="pe-tab<?= $i === 0 ? ' is-on' : '' ?>" role="tab" id="pe-tab-<?= e($key) ?>" aria-controls="pe-p-<?= e($key) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i ? ' tabindex="-1"' : '' ?> data-pe-tab="<?= e($key) ?>"><?= icon($tab['icon']) ?><?= e($tab['label']) ?></button>
      <?php $i++; endforeach; ?>
      <button class="pe-tab" role="tab" id="pe-tab-seo" aria-controls="pe-p-seo" aria-selected="false" tabindex="-1" data-pe-tab="seo"><?= icon('search-check') ?>SEO <span class="pe-tab__n pe-score-chip" data-pe-score-chip>–</span></button>
    </div>

    <div data-scope data-pe-scope="page">
      <?= $this->partial('admin/partials/entity-panels', ['def' => $def, 'p' => $p, 'row' => $row]) ?>
    </div>

    <section class="pe-panel" id="pe-p-seo" role="tabpanel" aria-labelledby="pe-tab-seo" hidden>
      <?= $this->partial('admin/partials/seo-panel', ['seo' => $seo, 'titleDefault' => str_replace('{page}', $title, $titlePattern), 'ogHelp' => 'Leave empty to use the ' . ($isUni ? 'cover photo' : 'page image') . ', or the default from Settings → SEO.']) ?>
    </section>
  </div>

  <aside class="pe__side" aria-label="Publish">
    <div class="card pe-card pe-pub">
      <?php if ($isUni): ?>
        <div class="ent-id">
          <span class="ent-id__badge monogram-adm" data-ent-badge><?= $row['logo_media_id'] ? '<img src="' . e(media_src((int) $row['logo_media_id'], 'uni_logo', 128)) . '" alt="">' : e(\App\Services\SiteData::monogram($row)) ?></span>
          <div><b><?= e($title) ?></b><small><?= e(trim(($row['city'] ?? '') . ($row['city'] ? ', ' : '') . 'Malaysia')) ?></small></div>
        </div>
      <?php endif; ?>
      <div class="field sf" data-pe-status>
        <div class="field__labelrow"><label class="field__label" for="pe-status">Status</label></div>
        <div class="select pe-status">
          <span class="pe-status__dot" data-pe-status-dot></span>
          <select class="input" id="pe-status">
            <?php foreach ($statusLabels as $sv => $sl): ?><option value="<?= e($sv) ?>"<?= $p['status'] === $sv ? ' selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?>
          </select><?= icon('chevrons-up-down', 'icon select__icon') ?>
        </div>
      </div>
      <div class="pe-pub__btns">
        <button class="btn btn--primary btn--block" type="button" data-pe-save><?= icon('save') ?>Save changes</button>
        <button class="btn btn--secondary btn--block" type="button" data-pe-preview><?= icon('eye') ?>Preview</button>
      </div>
      <p class="pe-hint" data-pe-hint><?= icon('circle-check') ?>All changes saved</p>
      <dl class="pe-meta">
        <div><dt>Address</dt><dd><a class="mono" href="<?= e($url) ?>" target="_blank" rel="noopener" data-pe-url><?= e($url) ?></a></dd></div>
        <div><dt>Last edited</dt><dd data-pe-edited><?= $lastEdit ? e(($lastEdit['name'] ?? 'Someone') . ', ' . time_ago($lastEdit['created_at'])) : e(time_ago($row['updated_at'])) ?></dd></div>
        <div><dt>Revisions</dt><dd><button class="link" type="button" data-pe-revisions data-pe-revcount><?= (int) $revisionCount ?> saved version<?= $revisionCount === 1 ? '' : 's' ?></button></dd></div>
      </dl>
    </div>
    <button class="card pe-card pe-scorecard" type="button" data-pe-tab="seo">
      <span class="ring" data-pe-ring style="--p:0"><span data-pe-ring-n>–</span></span>
      <span><b>SEO score</b><small data-pe-ring-note>Checking…</small></span>
      <?= icon('chevron-right') ?>
    </button>
    <div class="card pe-card ent-danger">
      <h2 class="pe-card__title">Delete</h2>
      <p class="pe-note">Removes the <?= e(strtolower($def['label'])) ?>, its page<?= $isUni ? ', programmes, gallery links' : '' ?> and FAQs. Photos stay in the media library.</p>
      <button class="btn btn--danger-ghost btn--sm" type="button" data-dialog-open="ent-del"><?= icon('trash-2') ?>Delete <?= e(strtolower($def['label'])) ?>…</button>
    </div>
  </aside>
</div>

<div class="pe-bar">
  <p class="pe-hint" data-pe-hint><?= icon('circle-check') ?>All changes saved</p>
  <button class="btn btn--secondary btn--sm" type="button" data-pe-preview aria-label="Preview"><?= icon('eye') ?></button>
  <button class="btn btn--primary btn--sm" type="button" data-pe-save><?= icon('save') ?>Save</button>
</div>

<?= $this->partial('admin/partials/entity-delete', ['def' => $def, 'row' => $row]) ?>

<!-- Icon picker -->
<dialog class="mdm mdm--icons" id="pe-icon-dlg" aria-labelledby="pe-icon-title">
  <div class="mdm__head">
    <div><h2 id="pe-icon-title">Choose an icon</h2><p class="mdm__sub"><?= count(\App\Services\Sections::icons()) ?> line icons that match the site style.</p></div>
    <button class="adm-iconbtn" type="button" data-mdm-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <div class="mdm__bar"><label class="toolbar__search"><?= icon('search') ?><span class="sr-only">Search icons</span><input class="input" type="search" id="pe-icon-q" placeholder="Search icons… e.g. plane, book, home" autocomplete="off"></label></div>
  <div class="mdm__body">
    <div class="ig" id="pe-icon-grid" role="listbox" aria-label="Icons">
      <?php foreach (\App\Services\Sections::icons() as $ic): ?>
        <button type="button" class="ig__item" role="option" aria-selected="false" data-icon="<?= e($ic) ?>" title="<?= e($ic) ?>"><?= icon($ic) ?><span><?= e(str_replace('-', ' ', $ic)) ?></span></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="mdm__foot"><button class="btn btn--ghost" type="button" data-icon-clear><?= icon('x') ?>No icon</button></div>
</dialog>

<dialog class="mdm mdm--sm" id="pe-confirm" aria-labelledby="pe-confirm-title">
  <div class="mdm__pad pe-confirm">
    <span class="pe-confirm__icon"><?= icon('triangle-alert') ?></span>
    <div><h2 id="pe-confirm-title" data-confirm-title></h2><p data-confirm-text></p></div>
  </div>
  <div class="mdm__foot">
    <button class="btn btn--secondary" type="button" data-confirm-no>Cancel</button>
    <button class="btn btn--danger" type="button" data-confirm-yes>Delete</button>
  </div>
</dialog>

<div class="adm-drawer-backdrop" id="pe-rev-backdrop" hidden></div>
<aside class="md-panel" id="pe-rev" aria-labelledby="pe-rev-title" hidden>
  <div class="md-panel__head"><h2 id="pe-rev-title">Revisions</h2><button class="adm-iconbtn" type="button" data-rev-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="md-panel__body">
    <p class="pe-note"><?= icon('info') ?>Each save keeps the version before it (the last <?= EntityService::MAX_REVISIONS ?>). Restoring also keeps your current version, so it can be undone.</p>
    <ol class="rev" data-rev-list></ol>
  </div>
</aside>

<template id="pe-link-options">
  <option value="none">No link</option>
  <option value="wa">WhatsApp chat (pre-filled message)…</option>
  <option value="url">Custom web address…</option>
  <?php foreach ($links as $group => $opts): ?>
    <optgroup label="<?= e($group) ?>"><?php foreach ($opts as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></optgroup>
  <?php endforeach; ?>
</template>

<?= $this->partial('admin/partials/media-modal') ?>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/cropper.min.js"></script>
<script src="/assets/admin/vendor/quill.min.js"></script>
<script src="/assets/admin/vendor/sortable.min.js"></script>
<script src="<?= e(asset('admin/js/media.js')) ?>"></script>
<script src="<?= e(asset('admin/js/page-editor.js')) ?>"></script>
<script src="<?= e(asset('admin/js/entities-admin.js')) ?>"></script>
<?php $this->stop(); ?>
