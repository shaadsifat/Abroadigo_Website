<?php
$this->layout('admin/layout', [
    'title'       => 'Pages',
    'description' => 'Every page of the website. Open one to edit its sections, SEO and settings.',
    'active'      => 'pages',
    'crumbs'      => [['Pages', null]],
]);
?>
<?php $this->start('actions'); ?>
  <button class="btn btn--primary" type="button" data-dialog-open="pg-new"><?= icon('plus') ?>New page</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>Each page is built from <b>sections</b> — a page hero, text, cards, FAQs and more. Open a page to add, reorder, hide or duplicate its sections.</p>
  <h3>System pages</h3>
  <p>Pages with a <?= icon('lock', 'icon icon--inline') ?> lock are part of the site structure. Their address can’t change and they can’t be deleted, but everything on them is editable.</p>
  <h3>New pages</h3>
  <p>New pages start as <b>drafts</b>, so visitors don’t see them until you publish. Use Preview to check them first.</p>
<?php $this->stop(); ?>

<section class="card card--flush">
  <div class="toolbar">
    <label class="toolbar__search">
      <?= icon('search') ?><span class="sr-only">Search pages</span>
      <input class="input" type="search" id="pg-q" placeholder="Search pages…" autocomplete="off">
    </label>
    <p class="toolbar__note"><?= count($pages) ?> pages</p>
  </div>
  <div class="table-wrap">
    <table class="table table--pages" id="pg-table">
      <thead>
        <tr><th scope="col">Page</th><th scope="col">Address</th><th scope="col" class="hide-sm">Template</th><th scope="col">Status</th><th scope="col" class="hide-sm">Sections</th><th scope="col" class="hide-sm">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
      </thead>
      <tbody>
        <?php foreach ($pages as $p): $url = '/' . $p['slug']; ?>
          <tr data-search="<?= e(mb_strtolower($p['title'] . ' ' . $url)) ?>">
            <td data-label="Page">
              <a class="pg-title" href="<?= e(admin_url('pages/' . $p['id'])) ?>">
                <span class="pg-title__icon"><?= icon($p['slug'] === '' ? 'house' : ($p['is_system'] ? 'file-text' : 'file-badge')) ?></span>
                <span><?= e($p['title']) ?><?php if ($p['is_system']): ?> <span class="pg-lock" title="System page — address locked, can’t be deleted"><?= icon('lock') ?><span class="sr-only">System page</span></span><?php endif; ?></span>
              </a>
            </td>
            <td data-label="Address"><a class="mono pg-url" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($url) ?><?= icon('external-link', 'icon icon--xs') ?></a></td>
            <td data-label="Template" class="hide-sm"><?= e($templates[$p['template']]['label'] ?? $p['template']) ?></td>
            <td data-label="Status"><span class="pill <?= $p['status'] === 'published' ? 'pill--green' : 'pill--grey' ?>"><?= $p['status'] === 'published' ? icon('circle-check') . 'Published' : icon('pencil') . 'Draft' ?></span></td>
            <td data-label="Sections" class="hide-sm"><?= (int) $p['visible'] ?><?= (int) $p['sections'] !== (int) $p['visible'] ? ' <span class="muted">(' . ((int) $p['sections'] - (int) $p['visible']) . ' hidden)</span>' : '' ?></td>
            <td data-label="Updated" class="hide-sm"><time datetime="<?= e(date('c', strtotime($p['updated_at']))) ?>" title="<?= e(date('j M Y, H:i', strtotime($p['updated_at']))) ?>"><?= e(time_ago($p['updated_at'])) ?></time></td>
            <td class="table__actions">
              <a class="btn btn--secondary btn--sm" href="<?= e(admin_url('pages/' . $p['id'])) ?>"><?= icon('square-pen') ?>Edit</a>
              <div class="adm-menu" data-menu>
                <button class="adm-iconbtn" type="button" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="More actions for <?= e($p['title']) ?>"><?= icon('ellipsis-vertical') ?></button>
                <div class="adm-menu__panel adm-menu__panel--sm" role="menu" hidden>
                  <a role="menuitem" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>View on site</a>
                  <?php if ($p['slug'] !== ''): ?>
                  <form class="is-plain" method="post" action="<?= e(admin_url('pages/' . $p['id'] . '/duplicate')) ?>"><?= csrf_field() ?><button role="menuitem" type="submit"><?= icon('copy') ?>Duplicate</button></form>
                  <?php endif; ?>
                  <?php if (!$p['is_system']): ?>
                  <form method="post" action="<?= e(admin_url('pages/' . $p['id'] . '/delete')) ?>" data-confirm="Delete “<?= e($p['title']) ?>”? This can’t be undone."><?= csrf_field() ?><button role="menuitem" class="is-danger" type="submit"><?= icon('trash-2') ?>Delete…</button></form>
                  <?php endif; ?>
                </div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="empty" id="pg-empty" hidden><h3>No pages match</h3><p>Try another word.</p></div>
  </div>
</section>

<dialog class="mdm mdm--sm" id="pg-new" aria-labelledby="pg-new-title">
  <form method="post" action="<?= e(admin_url('pages')) ?>">
    <?= csrf_field() ?>
    <div class="mdm__head">
      <div><h2 id="pg-new-title">New page</h2><p class="mdm__sub">It starts as a draft with a page hero. Add sections next.</p></div>
      <button class="adm-iconbtn" type="button" data-dialog-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="mdm__pad form-grid">
      <?= $this->partial('admin/partials/field', ['field' => ['type' => 'text', 'label' => 'Page name', 'help' => 'Also used as the H1 — you can change both later.'], 'name' => 'title', 'value' => '', 'rule' => (require base_path('app/config/field_rules.php'))['page_title'], 'error' => null]) ?>
      <div class="field">
        <div class="field__labelrow"><label class="field__label" for="f-slug">Address</label></div>
        <div class="input-prefix"><span class="input-prefix__pre"><?= e(rtrim(preg_replace('#^https?://#', '', (string) setting('general.base_url', config('app.url'))), '/')) ?>/</span><input class="input mono" id="f-slug" name="slug" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="160" placeholder="scholarships" data-slug-from="#f-title"></div>
        <div class="field__foot"><p class="field__help">Lowercase letters, numbers and hyphens. Filled in from the name.</p></div>
      </div>
    </div>
    <div class="mdm__foot">
      <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
      <button class="btn btn--primary" type="submit" data-loading-text="Creating…"><?= icon('plus') ?>Create page</button>
    </div>
  </form>
</dialog>

<?php $this->start('scripts'); ?>
<script src="<?= e(asset('admin/js/pages.js')) ?>"></script>
<?php $this->stop(); ?>
