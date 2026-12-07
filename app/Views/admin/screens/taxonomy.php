<?php
/** Study levels / fields of study list: drag order, show/hide, open the editor. Vars: $rows, $def, $type, $imgKey */
$isLevel = $type === 'level';
$isSvc = $type === 'service';
$isBlog = in_array($type, ['post_category', 'author', 'tag'], true);
$groups = $isSvc ? (array_column(\App\Services\EntityService::fields($def), 'options', 'key')['group_key'] ?? []) : [];
$this->layout('admin/layout', [
    'title'       => $def['plural'],
    'description' => match ($type) {
        'level' => 'The study levels shown as cards and as their own pages. Drag to change the order.',
        'service' => 'Every service has its own page. Drag to change the order on the Services page.',
        'post_category' => 'Each category has its own page with intro, featured post and SEO. Drag to change the order of the chips on the blog.',
        'author' => 'Authors shown on posts, with their own page (bio + posts). Real people only, with permission.',
        'tag' => 'Tags group posts across categories. Tag pages are hidden from Google unless you allow it.',
        default => 'The fields of study shown as image tiles and as their own pages. Drag to change the order.',
    },
    'active'      => $def['nav'],
    'crumbs'      => $isBlog ? [['Blog', admin_url('blog/posts')], [$def['plural'], null]] : [[$def['plural'], null]],
]);
$base = admin_url($def['admin']);
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="<?= e($isBlog ? '/blog' : '/' . rtrim($def['public'], '/')) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">View page</span></a>
  <button class="btn btn--primary" type="button" data-dialog-open="tax-new"><?= icon('plus') ?>Add <?= e(strtolower($def['label'])) ?></button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>The order here is the order on the home page, in menus and on the <?= e($def['plural']) ?> page.</p>
  <?php if ($isBlog): ?>
  <h3>Empty <?= e(strtolower($def['plural'])) ?></h3>
  <p>A <?= e(strtolower($def['label'])) ?> without published posts is hidden from the blog chips and its page is not indexed by Google until it has posts.</p>
  <?php elseif ($isSvc): ?>
  <h3>Groups</h3>
  <p>The Services page groups services by <b>Stage of the journey</b> (Basic tab).</p>
  <h3>WhatsApp message</h3>
  <p>Each service page has a WhatsApp button. Leave the message empty to use “Hi, I need help with {service}”.</p>
  <?php else: ?>
  <h3>Which universities appear</h3>
  <p>Each page lists the universities that have this <?= e(strtolower($def['label'])) ?> ticked on their <b>Basic</b> tab.</p>
  <?php endif; ?>
  <h3>Hidden</h3>
  <p>A hidden <?= e(strtolower($def['label'])) ?> disappears from cards, menus and filters, and its page shows “not found”.</p>
<?php $this->stop(); ?>

<?php if ($isBlog): ?><?= $this->partial('admin/partials/blog-tabs', ['on' => $type]) ?><?php endif; ?>
<section class="card card--flush">
  <ol class="tax" data-ent-sort="<?= e($base . '/reorder') ?>">
    <?php foreach ($rows as $i => $r):
      $img = $imgKey ? ($r[$imgKey] ?? null) : null;
      $thumb = $img ? media_src((int) $img, match ($type) { 'level', 'service' => 'page_hero', 'post_category' => 'category_banner', 'author' => 'author_1x1', default => 'field_tile_4x5' }, 200) : ''; ?>
      <li class="tax__item<?= $r['is_visible'] ? '' : ' is-off' ?>" data-id="<?= (int) $r['id'] ?>">
        <button class="ent-grip" type="button" data-ent-grip aria-label="Drag to reorder <?= e($r['name']) ?>"><?= icon('grip-vertical') ?></button>
        <a class="tax__main" href="<?= e($base . '/' . $r['id']) ?>">
          <span class="tax__art<?= $isLevel || $isSvc || $isBlog ? '' : ' tax__art--tile' ?><?= $type === 'author' ? ' tax__art--round' : '' ?>"><?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt="" loading="lazy"><?php else: ?><?= icon(($r['icon'] ?? '') ?: $def['icon']) ?><?php endif; ?></span>
          <span class="tax__text">
            <b><?= e($r['name']) ?></b>
            <small><?= e((string) ($isSvc ? $r['summary'] : ($isLevel ? ($r['short_text'] ?? '') : ($isBlog ? ($type === 'author' ? ($r['role_title'] ?? '') : ($r['description'] ?? '')) : ($r['subtitle'] ?? ''))))) ?></small>
            <span class="tax__meta">
              <?php if ($isBlog): ?><span><?= icon('newspaper', 'icon icon--xs') ?><?= (int) $r['n_posts'] ?> post<?= (int) $r['n_posts'] === 1 ? '' : 's' ?></span><?php if ($type === 'tag'): ?><span><?= icon('search-check', 'icon icon--xs') ?><?= $r['is_indexed'] ? 'Indexed' : 'Not indexed' ?></span><?php endif; ?>
              <?php elseif ($isSvc): ?><span><?= icon('route', 'icon icon--xs') ?><?= e($groups[$r['group_key']] ?? '') ?></span><span><?= icon('list-checks', 'icon icon--xs') ?><?= count(\App\Services\EntityService::jsonList($r['included'])) ?> included</span>
              <?php else: ?><span><?= icon('building-2', 'icon icon--xs') ?><?= (int) $r['n_unis'] ?> universit<?= (int) $r['n_unis'] === 1 ? 'y' : 'ies' ?></span><?php endif; ?>
              <?php if ($def['faq_scope']): ?><span><?= icon('circle-help', 'icon icon--xs') ?><?= (int) $r['n_faqs'] ?> FAQ<?= (int) $r['n_faqs'] === 1 ? '' : 's' ?></span><?php endif; ?>
              <?php if (!$img && !$isSvc && !$isBlog): ?><span class="tax__warn"><?= icon('image', 'icon icon--xs') ?>No image</span><?php endif; ?>
            </span>
          </span>
        </a>
        <label class="switch switch--sm"><input type="checkbox" data-ent-toggle="<?= e($base . '/' . $r['id'] . '/toggle') ?>"<?= $r['is_visible'] ? ' checked' : '' ?> aria-label="Show <?= e($r['name']) ?> on the site"><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span><span class="switch__text hide-sm" data-on="Visible" data-off="Hidden"><?= $r['is_visible'] ? 'Visible' : 'Hidden' ?></span></label>
        <a class="btn btn--secondary btn--sm" href="<?= e($base . '/' . $r['id']) ?>"><?= icon('square-pen') ?><span class="hide-sm">Edit</span></a>
      </li>
    <?php endforeach; ?>
  </ol>
</section>

<dialog class="mdm mdm--sm" id="tax-new" aria-labelledby="tax-new-title">
  <form method="post" action="<?= e($base . '/new') ?>">
    <?= csrf_field() ?>
    <div class="mdm__head">
      <div><h2 id="tax-new-title">Add <?= e(strtolower($def['label'])) ?></h2><p class="mdm__sub">It starts hidden. Fill it in, then make it visible.</p></div>
      <button class="adm-iconbtn" type="button" data-dialog-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="mdm__pad form-grid">
      <?= $this->partial('admin/partials/field', ['field' => ['type' => 'text', 'label' => 'Name'], 'name' => 'name', 'value' => '', 'rule' => (require base_path('app/config/field_rules.php'))['card_title'], 'error' => null]) ?>
    </div>
    <div class="mdm__foot">
      <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
      <button class="btn btn--primary" type="submit"><?= icon('plus') ?>Create</button>
    </div>
  </form>
</dialog>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/sortable.min.js"></script>
<script src="<?= e(asset('admin/js/entities-admin.js')) ?>"></script>
<?php $this->stop(); ?>
