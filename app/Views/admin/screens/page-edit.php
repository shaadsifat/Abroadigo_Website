<?php
/**
 * Page editor (PLAN 10.1 editing screens, 10.4 section builder, 10.11 SEO panel).
 * Tabs: Sections · SEO · Settings. Sticky side panel with status, save, preview, revisions, SEO score.
 */
use App\Core\Auth;
use App\Services\Sections;

$p = $state['page'];
$seo = $state['seo'];
$isHome = $page['slug'] === '';
$system = (bool) $page['is_system'];
$baseUrl = rtrim((string) setting('general.base_url', config('app.url')), '/');
$this->layout('admin/layout', [
    'title'       => $p['title'],
    'description' => null,
    'active'      => 'pages',
    'crumbs'      => [['Pages', admin_url('pages')], [$p['title'], null]],
]);
$defaultOg = (int) setting('seo.og_default_image', 0);
$defaultOgPic = $defaultOg ? \App\Services\ImageService::picture($defaultOg, 'og_image') : null;
$cfg = [
    'id' => (int) $page['id'], 'endpoint' => admin_url('pages/' . $page['id']), 'updated' => $page['updated_at'],
    'template' => $p['template'], 'system' => $system, 'isHome' => $isHome,
    'site' => (string) setting('general.site_name', 'Abroadigo Education'),
    'host' => preg_replace('#^https?://#', '', $baseUrl),
    'titlePattern' => (string) setting('seo.title_pattern', '{page} | Abroadigo Education'),
    'defaultDescription' => (string) setting('seo.default_description', ''),
    'defaultOg' => $defaultOgPic ? $defaultOgPic['base'] . '-' . end($defaultOgPic['widths']) . '.' . end($defaultOgPic['formats']) : null,
    'minWords' => $minWords[$p['template']] ?? $minWords['default'],
    'h1Types' => array_keys(array_filter($types, static fn ($t) => !empty($t['h1']))),
];
?>
<?php $this->start('head'); ?>
<link rel="stylesheet" href="/assets/admin/vendor/cropper.min.css">
<link rel="stylesheet" href="/assets/admin/vendor/quill.snow.css">
<?php $this->stop(); ?>

<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="<?= e('/' . $page['slug']) ?>" target="_blank" rel="noopener" data-pe-live><?= icon('external-link') ?><span class="hide-sm">View live</span></a>
  <button class="btn btn--secondary" type="button" data-pe-preview><?= icon('eye') ?>Preview</button>
  <button class="btn btn--primary" type="button" data-pe-save><?= icon('save') ?>Save</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>A page is a stack of <b>sections</b>. Click a section to open its fields. Drag the <?= icon('grip-vertical', 'icon icon--inline') ?> handle (or use the arrow keys on it) to change the order.</p>
  <h3>Hide, background, duplicate</h3>
  <p>The eye hides a section without deleting it. The three dots pick a white, soft grey or navy background. Duplicate copies a section with all its content.</p>
  <h3>Saving</h3>
  <p>Press <kbd>Ctrl</kbd> + <kbd>S</kbd> (or <kbd>⌘</kbd> + <kbd>S</kbd>) to save. Unsaved work is also kept on this device every 20 seconds, so nothing is lost if the browser closes. Every save keeps the previous version under <b>Revisions</b>.</p>
  <h3>Preview</h3>
  <p><b>Preview</b> opens the page in a new tab with your unsaved changes. Visitors don’t see them until you save.</p>
  <h3>SEO</h3>
  <p>The SEO tab shows how the page looks on Google and when shared, with a checklist. It gives advice; it never stops you saving.</p>
<?php $this->stop(); ?>

<script type="application/json" id="pe-config"><?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>

<div class="pe" id="pe">
  <div class="pe__main">
    <div class="pe-draft" id="pe-draft" role="status" hidden>
      <span class="pe-draft__icon"><?= icon('rotate-ccw') ?></span>
      <p><b>Unsaved changes found on this device</b> <span data-pe-draft-when></span>. Restore them?</p>
      <div class="pe-draft__btns"><button class="btn btn--primary btn--sm" type="button" data-pe-draft-restore>Restore</button><button class="btn btn--ghost btn--sm" type="button" data-pe-draft-discard>Discard</button></div>
    </div>

    <div class="pe-tabs" role="tablist" aria-label="Page editor">
      <button class="pe-tab is-on" role="tab" id="pe-tab-sections" aria-controls="pe-p-sections" aria-selected="true" data-pe-tab="sections"><?= icon('blocks') ?>Sections <span class="pe-tab__n" data-pe-count><?= count($state['sections']) ?></span></button>
      <button class="pe-tab" role="tab" id="pe-tab-seo" aria-controls="pe-p-seo" aria-selected="false" tabindex="-1" data-pe-tab="seo"><?= icon('search-check') ?>SEO <span class="pe-tab__n pe-score-chip" data-pe-score-chip>–</span></button>
      <button class="pe-tab" role="tab" id="pe-tab-settings" aria-controls="pe-p-settings" aria-selected="false" tabindex="-1" data-pe-tab="settings"><?= icon('settings') ?>Settings</button>
    </div>

    <!-- ============================================================ Sections -->
    <section class="pe-panel" id="pe-p-sections" role="tabpanel" aria-labelledby="pe-tab-sections">
      <div class="pe-secs" id="pe-secs">
        <?php foreach ($state['sections'] as $s): ?>
          <?= $this->partial('admin/partials/section-card', ['s' => $s, 'open' => false]) ?>
        <?php endforeach; ?>
      </div>
      <div class="empty pe-empty" id="pe-empty"<?= $state['sections'] ? ' hidden' : '' ?>>
        <span class="empty__art"><?= icon('blocks') ?></span>
        <h3>This page has no sections yet</h3>
        <p><?= $isHome ? 'The home page shows its holding page until you add sections. Add the first one to start.' : 'Add a page hero first, then text, cards or FAQs.' ?></p>
      </div>
      <button class="pe-add" type="button" data-pe-add><span class="pe-add__plus"><?= icon('plus') ?></span>Add section</button>
    </section>

    <!-- ============================================================ SEO (PLAN 10.11) -->
    <section class="pe-panel" id="pe-p-seo" role="tabpanel" aria-labelledby="pe-tab-seo" hidden>
      <div class="pe-seo">
        <div class="card pe-card" data-scope data-pe-scope="seo">
          <h2 class="pe-card__title">Search engines</h2>
          <div class="form-grid">
            <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'meta_title', 'label' => 'Meta title', 'type' => 'text', 'rule' => 'meta_title', 'help' => 'Leave empty to use “' . str_replace('{page}', $p['title'], $cfg['titlePattern']) . '”.'], 'v' => $seo['meta_title']]) ?>
            <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'rule' => 'meta_description', 'help' => 'The grey text under the title on Google.'], 'v' => $seo['meta_description']]) ?>
            <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'focus_keyword', 'label' => 'Focus keyword', 'type' => 'text', 'rule' => 'short_text', 'help' => 'The search phrase this page should rank for, e.g. “study in Malaysia”. Used only by the checklist.'], 'v' => $seo['focus_keyword']]) ?>
            <div class="pe-robots">
              <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'robots_index', 'label' => 'Show this page on Google (index)', 'type' => 'toggle'], 'v' => $seo['robots_index']]) ?>
              <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'robots_follow', 'label' => 'Let Google follow its links (follow)', 'type' => 'toggle'], 'v' => $seo['robots_follow']]) ?>
            </div>
          </div>
          <h2 class="pe-card__title pe-card__title--gap">Social sharing</h2>
          <div class="form-grid">
            <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'og_title', 'label' => 'Share title', 'type' => 'text', 'rule' => 'og_title', 'help' => 'Leave empty to use the meta title.'], 'v' => $seo['og_title']]) ?>
            <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'og_description', 'label' => 'Share description', 'type' => 'textarea', 'rule' => 'og_description', 'help' => 'Leave empty to use the meta description.'], 'v' => $seo['og_description']]) ?>
            <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'og_media_id', 'label' => 'Share image', 'type' => 'image', 'slot' => 'og_image', 'help' => 'Leave empty to use the page image, or the default from Settings → SEO.'], 'v' => $seo['og_media_id']]) ?>
          </div>
          <details class="sec__adv pe-adv">
            <summary><?= icon('settings') ?>Advanced</summary>
            <div class="form-grid">
              <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'canonical_url', 'label' => 'Canonical URL', 'type' => 'text', 'help' => 'Only if this content also lives at another address. Leave empty normally.'], 'v' => $seo['canonical_url']]) ?>
              <?php if (Auth::hasRole('super_admin')): ?>
                <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'schema_extra', 'label' => 'Extra schema (JSON-LD)', 'type' => 'textarea', 'help' => 'For experts. Must be valid JSON. Added to the page as structured data.'], 'v' => $seo['schema_extra']]) ?>
              <?php endif; ?>
            </div>
          </details>
        </div>

        <div class="pe-seo__side">
          <div class="card pe-card">
            <h2 class="pe-card__title">Google preview</h2>
            <div class="serp" aria-live="polite">
              <div class="serp__site"><span class="serp__fav"><img src="/assets/brand/favicon-32.png" alt="" width="18" height="18"></span><span><b data-serp-site></b><small data-serp-url></small></span></div>
              <p class="serp__title" data-serp-title></p>
              <p class="serp__desc" data-serp-desc></p>
            </div>
          </div>
          <div class="card pe-card">
            <h2 class="pe-card__title">Share preview <small>Facebook · WhatsApp · LinkedIn</small></h2>
            <div class="share">
              <div class="share__img" data-share-img><?= icon('image') ?></div>
              <div class="share__body"><small data-share-host></small><b data-share-title></b><p data-share-desc></p></div>
            </div>
          </div>
          <div class="card pe-card">
            <h2 class="pe-card__title">SEO checklist <span class="pe-score" data-pe-score>–</span></h2>
            <ul class="seo-check" data-seo-check></ul>
            <p class="pe-note"><?= icon('info') ?>Advice only — it never stops you saving.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================ Settings -->
    <section class="pe-panel" id="pe-p-settings" role="tabpanel" aria-labelledby="pe-tab-settings" hidden>
      <div class="card pe-card" data-scope data-pe-scope="page">
        <div class="form-grid">
          <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'title', 'label' => 'Page name', 'type' => 'text', 'required' => true, 'help' => 'Shown in the admin, the breadcrumb and the default browser title.'], 'v' => $p['title']]) ?>
          <div class="field sf" data-f="slug" data-ft="text">
            <div class="field__labelrow"><label class="field__label" for="pe-slug">Address (slug)</label>
              <span class="tip" data-tip-wrap><button type="button" class="tip__btn" aria-label="About this field" aria-describedby="pe-slug-tip" aria-expanded="false"><?= icon('info') ?></button>
                <span class="tip__bubble" role="tooltip" id="pe-slug-tip"><strong>URL slug</strong>Recommended: <b>3–60 characters</b>, <b>1–7 words</b> (hyphenated)<br>Hard limit: 160 characters<br><span class="tip__why">Why: short, readable addresses rank and share better. Lowercase a–z, 0–9 and hyphens only.</span><span class="tip__ex">Example: “study-in-malaysia”</span></span></span>
            </div>
            <div class="input-prefix<?= $system ? ' is-locked' : '' ?>">
              <span class="input-prefix__pre"><?= e($cfg['host']) ?>/</span>
              <input class="input mono" id="pe-slug" data-v value="<?= e($p['slug']) ?>" maxlength="160"<?= $system ? ' readonly aria-readonly="true"' : '' ?> data-counter data-min="3" data-max="60" data-wmin="1" data-wmax="7" data-hard="160" pattern="[a-z0-9]+(-[a-z0-9]+)*">
              <?php if ($system): ?><span class="input-prefix__lock" title="System page — the address is locked"><?= icon('lock') ?></span><?php endif; ?>
            </div>
            <div class="field__foot">
              <p class="field__help"><?= $system ? 'System page: the address is fixed so links never break.' : 'Changing it later keeps old links working with an automatic redirect.' ?></p>
              <?php if (!$system): ?><span class="counter" data-counter-out></span><?php endif; ?>
            </div>
          </div>
          <div class="field sf" data-f="template" data-ft="select">
            <div class="field__labelrow"><label class="field__label" for="pe-template">Template</label></div>
            <div class="select">
              <select class="input" id="pe-template" data-v<?= $system ? ' disabled' : '' ?>>
                <?php foreach ($templates as $tk => $tv): if ($system && $tk !== $p['template']) { continue; } if (!$system && in_array($tk, ['home'], true)) { continue; } ?>
                  <option value="<?= e($tk) ?>"<?= $tk === $p['template'] ? ' selected' : '' ?>><?= e($tv['label']) ?></option>
                <?php endforeach; ?>
              </select><?= icon('chevrons-up-down', 'icon select__icon') ?>
            </div>
            <div class="field__foot"><p class="field__help">Decides which section types are available. <?= $system ? 'Fixed for system pages.' : 'Save after changing it to update the list.' ?></p></div>
          </div>
          <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'hero_media_id', 'label' => 'Page image', 'type' => 'image', 'slot' => 'page_hero', 'help' => 'Used for share previews and listings when the page has no share image of its own.'], 'v' => $p['hero_media_id']]) ?>
        </div>
      </div>
    </section>
  </div>

  <!-- ============================================================ Side panel -->
  <aside class="pe__side" aria-label="Publish">
    <div class="card pe-card pe-pub">
      <div class="field sf" data-pe-status>
        <div class="field__labelrow"><label class="field__label" for="pe-status">Status</label></div>
        <div class="select pe-status">
          <span class="pe-status__dot" data-pe-status-dot></span>
          <select class="input" id="pe-status"<?= $isHome ? ' disabled' : '' ?>>
            <?php foreach (\App\Services\PageService::STATUSES as $sv => $sl): ?><option value="<?= e($sv) ?>"<?= $p['status'] === $sv ? ' selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?>
          </select><?= icon('chevrons-up-down', 'icon select__icon') ?>
        </div>
        <?php if ($isHome): ?><p class="field__help">The home page is always published.</p><?php endif; ?>
      </div>
      <div class="pe-pub__btns">
        <button class="btn btn--primary btn--block" type="button" data-pe-save><?= icon('save') ?>Save changes</button>
        <button class="btn btn--secondary btn--block" type="button" data-pe-preview><?= icon('eye') ?>Preview</button>
      </div>
      <p class="pe-hint" data-pe-hint><?= icon('circle-check') ?>All changes saved</p>
      <dl class="pe-meta">
        <div><dt>Address</dt><dd><a class="mono" href="<?= e('/' . $page['slug']) ?>" target="_blank" rel="noopener" data-pe-url>/<?= e($page['slug']) ?></a></dd></div>
        <div><dt>Last edited</dt><dd data-pe-edited><?= $lastEdit ? e(($lastEdit['name'] ?? 'Someone') . ', ' . time_ago($lastEdit['created_at'])) : e(time_ago($page['updated_at'])) ?></dd></div>
        <div><dt>Revisions</dt><dd><button class="link" type="button" data-pe-revisions data-pe-revcount><?= (int) $revisionCount ?> saved version<?= $revisionCount === 1 ? '' : 's' ?></button></dd></div>
      </dl>
    </div>
    <button class="card pe-card pe-scorecard" type="button" data-pe-tab="seo">
      <span class="ring" data-pe-ring style="--p:0"><span data-pe-ring-n>–</span></span>
      <span><b>SEO score</b><small data-pe-ring-note>Checking…</small></span>
      <?= icon('chevron-right') ?>
    </button>
  </aside>
</div>

<!-- Mobile save bar -->
<div class="pe-bar">
  <p class="pe-hint" data-pe-hint><?= icon('circle-check') ?>All changes saved</p>
  <button class="btn btn--secondary btn--sm" type="button" data-pe-preview aria-label="Preview"><?= icon('eye') ?></button>
  <button class="btn btn--primary btn--sm" type="button" data-pe-save><?= icon('save') ?>Save</button>
</div>

<!-- Add section gallery -->
<dialog class="mdm" id="pe-add-dlg" aria-labelledby="pe-add-title">
  <div class="mdm__head">
    <div><h2 id="pe-add-title">Add a section</h2><p class="mdm__sub">Only the sections that fit a “<?= e($templates[$p['template']]['label'] ?? $p['template']) ?>” page are shown.</p></div>
    <button class="adm-iconbtn" type="button" data-mdm-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <div class="mdm__body">
    <div class="sg" role="list">
      <?php foreach ($allowed as $t): $def = $types[$t]; ?>
        <button type="button" class="sg__item" role="listitem" data-pe-type="<?= e($t) ?>">
          <span class="sg__thumb"><?= $this->partial('admin/partials/section-thumb', ['kind' => $def['thumb'] ?? 'text']) ?></span>
          <span class="sg__name"><?= icon($def['icon']) ?><?= e($def['label']) ?></span>
          <span class="sg__desc"><?= e($def['desc'] ?? '') ?></span>
          <?php if (!empty($def['phase'])): ?><span class="pill pill--grey sg__phase">Public design in phase <?= (int) $def['phase'] ?></span><?php endif; ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</dialog>

<!-- Icon picker -->
<dialog class="mdm mdm--icons" id="pe-icon-dlg" aria-labelledby="pe-icon-title">
  <div class="mdm__head">
    <div><h2 id="pe-icon-title">Choose an icon</h2><p class="mdm__sub"><?= count(Sections::icons()) ?> line icons that match the site style.</p></div>
    <button class="adm-iconbtn" type="button" data-mdm-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <div class="mdm__bar"><label class="toolbar__search"><?= icon('search') ?><span class="sr-only">Search icons</span><input class="input" type="search" id="pe-icon-q" placeholder="Search icons… e.g. plane, book, home" autocomplete="off"></label></div>
  <div class="mdm__body">
    <div class="ig" id="pe-icon-grid" role="listbox" aria-label="Icons">
      <?php foreach (Sections::icons() as $ic): ?>
        <button type="button" class="ig__item" role="option" aria-selected="false" data-icon="<?= e($ic) ?>" title="<?= e($ic) ?>"><?= icon($ic) ?><span><?= e(str_replace('-', ' ', $ic)) ?></span></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="mdm__foot"><button class="btn btn--ghost" type="button" data-icon-clear><?= icon('x') ?>No icon</button></div>
</dialog>

<!-- Confirm -->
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

<!-- Revisions -->
<div class="adm-drawer-backdrop" id="pe-rev-backdrop" hidden></div>
<aside class="md-panel" id="pe-rev" aria-labelledby="pe-rev-title" hidden>
  <div class="md-panel__head"><h2 id="pe-rev-title">Revisions</h2><button class="adm-iconbtn" type="button" data-rev-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="md-panel__body">
    <p class="pe-note"><?= icon('info') ?>Each save keeps the version before it (the last <?= \App\Services\PageService::MAX_REVISIONS ?>). Restoring also keeps your current version, so it can be undone.</p>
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
<?php $this->stop(); ?>
