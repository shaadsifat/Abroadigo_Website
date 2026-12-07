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
$type = $def['type'];
$isBlog = in_array($type, ['post', 'post_category', 'author', 'tag'], true);
$schedule = !empty($def['schedule']);
$this->layout('admin/layout', [
    'title'       => pt($title) !== '' ? html_entity_decode(pt($title)) : $title,
    'description' => null,
    'active'      => $def['nav'],
    'crumbs'      => $isBlog ? [['Blog', admin_url('blog/posts')], [$def['plural'], admin_url($def['admin'])], [$title, null]] : [[$def['plural'], admin_url($def['admin'])], [$title, null]],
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
$statusLabels = $schedule ? ['draft' => 'Draft (hidden)', 'scheduled' => 'Scheduled', 'published' => 'Published']
    : ($def['status'] === 'status' ? ['draft' => 'Draft (hidden)', 'published' => 'Published'] : ['draft' => 'Hidden', 'published' => 'Visible on the site']);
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
  <?php elseif ($type === 'post'): ?>
    <p>Write in the <b>Write</b> tab; category, tags, author and cover are under <b>Details</b>.</p>
    <h3>Headings make the contents list</h3>
    <p>Use <b>H2</b> for each main section and <b>H3</b> inside it. The table of contents and reading time are built for you, and a “Chat on WhatsApp” box is added after the 2nd section.</p>
    <h3>Extras in the toolbar</h3>
    <p><b>Tip / Note / Warning</b> boxes, <b>tables</b>, <b>YouTube</b> videos (paste the video link; it only loads when a visitor presses play) and images from the media library. Put a short line in <i>italics</i> right under an image to make it the caption.</p>
    <h3>Publishing</h3>
    <p>Choose <b>Scheduled</b> and a future date to publish automatically. Questions in the <b>FAQ</b> tab appear under the article and in Google’s FAQ data.</p>
  <?php elseif ($type === 'notice'): ?>
    <p>Notices are short and official. Say what is happening, who it is for and what to do next.</p>
    <h3>Events</h3>
    <p>Choose type <b>Event</b> to add the date, time and place. Events are listed on the Events page with a “Remind me on WhatsApp” button.</p>
    <h3>Expiry and the announcement bar</h3>
    <p>On the <b>Display</b> tab: pin, mark as important, show in the bar on every page, and set an expiry date after which it is archived.</p>
  <?php elseif ($isBlog): ?>
    <p>This is the <b><?= e(strtolower($def['label'])) ?></b> page on the blog. Empty blocks are hidden on the site.</p>
  <?php else: ?>
    <p>This is the <b><?= e(strtolower($def['label'])) ?></b> page and the card shown in lists. Empty blocks are hidden on the site.</p>
    <?php if ($type !== 'service'): ?>
    <h3>Universities on this page</h3>
    <p>The list of universities is automatic: tick this <?= e(strtolower($def['label'])) ?> on each university’s <b>Basic</b> tab.</p>
    <?php endif; ?>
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
      <?= $this->partial('admin/partials/seo-panel', ['seo' => $seo, 'titleDefault' => str_replace('{page}', html_entity_decode(pt($title)), $titlePattern), 'ogHelp' => 'Leave empty to use the ' . ($isUni || $type === 'post' ? 'cover photo' : 'page image') . ', or the default from Settings → SEO.']) ?>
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
      <?php if ($schedule): ?>
        <div class="field sf pe-pubat" data-pe-pubat>
          <div class="field__labelrow"><label class="field__label" for="pe-pubat">Publish date</label>
            <span class="tip" data-tip-wrap><button type="button" class="tip__btn" aria-label="About this field" aria-describedby="pe-pubat-tip" aria-expanded="false"><?= icon('info') ?></button><span class="tip__bubble" role="tooltip" id="pe-pubat-tip"><strong>Publish date</strong>Shown on the <?= e(strtolower($def['label'])) ?>. Leave empty to use the moment you publish. A future date with “Scheduled” publishes it automatically.</span></span>
          </div>
          <div class="dtf"><input class="input" type="datetime-local" id="pe-pubat" value="<?= e((string) ($p['published_at'] ?? '')) ?>" step="60"><button class="btn btn--ghost btn--sm" type="button" data-dt-clear<?= empty($p['published_at']) ? ' hidden' : '' ?>><?= icon('x') ?>Clear</button></div>
        </div>
      <?php endif; ?>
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
      <p class="pe-note">Removes the <?= e(strtolower($def['label'])) ?>, its page<?= $isUni ? ', programmes, gallery links' : '' ?><?= $def['faq_scope'] ? ' and FAQs' : '' ?>.<?= in_array($type, ['post_category', 'author'], true) ? ' Its posts stay, without a ' . e(strtolower($def['label'])) . '.' : '' ?> Photos stay in the media library.</p>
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

<?= $this->partial('admin/partials/editor-dialogs', ['links' => $links]) ?>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/cropper.min.js"></script>
<script src="/assets/admin/vendor/quill.min.js"></script>
<script src="/assets/admin/vendor/sortable.min.js"></script>
<script src="<?= e(asset('admin/js/media.js')) ?>"></script>
<script src="<?= e(asset('admin/js/page-editor.js')) ?>"></script>
<script src="<?= e(asset('admin/js/entities-admin.js')) ?>"></script>
<?php $this->stop(); ?>
