<?php
/** Featured order (PLAN 10.5): drag-sort the universities shown on the home page. */
use App\Services\SiteData;

$this->layout('admin/layout', [
    'title'       => 'Featured universities',
    'description' => 'The universities on the home page, in this order. Drag to reorder.',
    'active'      => 'universities',
    'crumbs'      => [['Universities', admin_url('universities')], ['Featured order', null]],
]);
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="/" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">View home page</span></a>
  <button class="btn btn--primary" type="button" data-feat-save><?= icon('save') ?>Save order</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>The home page shows the first <b><?= (int) $homeCount ?></b> (change the number in Pages → Home → Featured universities). If none are featured, it shows the first universities A–Z.</p>
<?php $this->stop(); ?>

<div class="feat">
  <section class="card pe-card">
    <h2 class="pe-card__title">On the home page <small data-feat-n><?= count($rows) ?> featured</small></h2>
    <ol class="feat__list" data-feat-list data-home="<?= (int) $homeCount ?>">
      <?php foreach ($rows as $r): ?>
        <li class="feat__item" data-id="<?= (int) $r['id'] ?>">
          <button class="ent-grip" type="button" data-ent-grip aria-label="Drag to reorder <?= e($r['name']) ?>"><?= icon('grip-vertical') ?></button>
          <span class="feat__n"></span>
          <span class="monogram-adm"><?php if ($r['logo_media_id']): ?><img src="<?= e(media_src((int) $r['logo_media_id'], 'uni_logo', 64)) ?>" alt=""><?php else: ?><?= e(SiteData::monogram($r)) ?><?php endif; ?></span>
          <span class="feat__name"><b><?= e($r['name']) ?></b><small><?= $r['status'] === 'published' ? e($r['city'] ?: 'Malaysia') : '<span class="pill pill--amber">Draft — not shown</span>' ?></small></span>
          <button class="adm-iconbtn adm-iconbtn--sm" type="button" data-feat-up aria-label="Move up"><?= icon('chevron-up') ?></button>
          <button class="adm-iconbtn adm-iconbtn--sm" type="button" data-feat-down aria-label="Move down"><?= icon('chevron-down') ?></button>
          <button class="adm-iconbtn adm-iconbtn--sm" type="button" data-feat-remove aria-label="Remove from featured"><?= icon('x') ?></button>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="empty-row" data-feat-empty<?= $rows ? ' hidden' : '' ?>><?= icon('star') ?>No featured universities yet — add some below.</p>
  </section>
  <section class="card pe-card">
    <h2 class="pe-card__title">Add to featured</h2>
    <div class="feat__add">
      <div class="select">
        <label class="sr-only" for="feat-pick">University</label>
        <select class="input" id="feat-pick">
          <option value="">Choose a university…</option>
          <?php foreach ($others as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e($o['name']) ?></option><?php endforeach; ?>
        </select><?= icon('chevrons-up-down', 'icon select__icon') ?>
      </div>
      <button class="btn btn--secondary" type="button" data-feat-add><?= icon('plus') ?>Add</button>
    </div>
    <p class="field__help" style="margin-top:10px">Tip: featured universities look best with a card photo and card text.</p>
  </section>
</div>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/sortable.min.js"></script>
<script src="<?= e(asset('admin/js/entities-admin.js')) ?>"></script>
<?php $this->stop(); ?>
