<?php
/** Universities list (PLAN 10.5): logo, name, city, levels, featured star, status, completeness, updated. */
use App\Services\SiteData;

$this->layout('admin/layout', [
    'title'       => 'Universities',
    'description' => 'Every university has its own landing page. Click one to edit it tab by tab.',
    'active'      => 'universities',
    'crumbs'      => [['Universities', null]],
]);
$featured = count(array_filter($rows, static fn ($r) => $r['is_featured']));
$live = count(array_filter($rows, static fn ($r) => $r['status'] === 'published'));
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--secondary" href="<?= e(admin_url('universities/media')) ?>"><?= icon('image') ?>Photos &amp; logos</a>
  <a class="btn btn--secondary" href="<?= e(admin_url('universities/featured')) ?>"><?= icon('star') ?>Featured order</a>
  <button class="btn btn--primary" type="button" data-dialog-open="uni-new"><?= icon('plus') ?>Add university</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>The <?= icon('star', 'icon icon--inline') ?> star puts a university on the home page. Set their order under <b>Featured order</b>.</p>
  <h3>Completeness</h3>
  <p>The bar shows how many recommended details are filled in: city, card text, overview, cover photo, logo, website, type, intakes, entry requirements, address, levels, programmes, gallery, campus life and facilities. Text still marked [DUMMY] does not count.</p>
  <h3>Order on the site</h3>
  <p>The universities page lists them in this order (A–Z by default). Drag the <?= icon('grip-vertical', 'icon icon--inline') ?> handle to change it.</p>
<?php $this->stop(); ?>

<div class="stat-grid stat-grid--3 uni-stats">
  <div class="stat"><div class="stat__icon"><?= icon('building-2') ?></div><p class="stat__label">Universities</p><p class="stat__value"><?= count($rows) ?></p><p class="stat__meta">each with its own page</p></div>
  <div class="stat"><div class="stat__icon stat__icon--green"><?= icon('circle-check') ?></div><p class="stat__label">Published</p><p class="stat__value"><?= $live ?></p><p class="stat__meta"><?= count($rows) - $live ?> draft<?= count($rows) - $live === 1 ? '' : 's' ?></p></div>
  <div class="stat"><div class="stat__icon stat__icon--amber"><?= icon('star') ?></div><p class="stat__label">Featured</p><p class="stat__value" data-feat-count><?= $featured ?></p><p class="stat__meta">on the home page</p></div>
</div>

<section class="card card--flush">
  <div class="toolbar">
    <label class="toolbar__search">
      <?= icon('search') ?><span class="sr-only">Search universities</span>
      <input class="input" type="search" id="ent-q" placeholder="Search by name or city…" autocomplete="off">
    </label>
    <p class="toolbar__note" data-ent-count><?= count($rows) ?> universities</p>
  </div>
  <div class="table-wrap">
    <table class="table table--unis">
      <thead><tr><th scope="col" class="w-grip"><span class="sr-only">Order</span></th><th scope="col">University</th><th scope="col" class="hide-sm">Levels</th><th scope="col">Featured</th><th scope="col">Status</th><th scope="col" class="hide-sm">Complete</th><th scope="col" class="hide-sm">Updated</th></tr></thead>
      <tbody data-ent-sort="<?= e(admin_url('universities/reorder')) ?>">
        <?php foreach ($rows as $r): $edit = admin_url('universities/' . $r['id']); ?>
          <tr data-id="<?= (int) $r['id'] ?>" data-search="<?= e(mb_strtolower($r['name'] . ' ' . $r['short_name'] . ' ' . $r['city'])) ?>">
            <td class="w-grip"><button class="ent-grip" type="button" data-ent-grip aria-label="Drag to reorder <?= e($r['name']) ?>"><?= icon('grip-vertical') ?></button></td>
            <td data-label="University">
              <a class="uni-row" href="<?= e($edit) ?>">
                <span class="monogram-adm"><?php if ($r['logo_media_id']): ?><img src="<?= e(media_src((int) $r['logo_media_id'], 'uni_logo', 64)) ?>" alt="" loading="lazy"><?php else: ?><?= e(SiteData::monogram($r)) ?><?php endif; ?></span>
                <span><b><?= e($r['name']) ?></b><small><?= $r['city'] ? icon('map-pin', 'icon icon--xs') . e($r['city']) : '<span class="muted">No city yet</span>' ?></small></span>
              </a>
            </td>
            <td data-label="Levels" class="hide-sm">
              <?php if ($r['level_names']): ?><span class="chips-adm"><?php foreach (array_slice($r['level_names'], 0, 3) as $ln): ?><span class="chip-adm"><?= e($ln) ?></span><?php endforeach; ?><?= count($r['level_names']) > 3 ? '<span class="chip-adm chip-adm--more">+' . (count($r['level_names']) - 3) . '</span>' : '' ?></span>
              <?php else: ?><span class="muted">Not set</span><?php endif; ?>
            </td>
            <td data-label="Featured">
              <button class="star-btn<?= $r['is_featured'] ? ' is-on' : '' ?>" type="button" data-uni-star="<?= (int) $r['id'] ?>" aria-pressed="<?= $r['is_featured'] ? 'true' : 'false' ?>" aria-label="Feature <?= e($r['name']) ?> on the home page" title="<?= $r['is_featured'] ? 'Featured on the home page' : 'Not featured' ?>"><?= icon('star') ?></button>
            </td>
            <td data-label="Status">
              <label class="switch switch--sm" title="Published"><input type="checkbox" data-ent-toggle="<?= e(admin_url('universities/' . $r['id'] . '/toggle')) ?>"<?= $r['status'] === 'published' ? ' checked' : '' ?> aria-label="Publish <?= e($r['name']) ?>"><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span><span class="switch__text" data-on="Published" data-off="Draft"><?= $r['status'] === 'published' ? 'Published' : 'Draft' ?></span></label>
            </td>
            <td data-label="Complete" class="hide-sm">
              <span class="meter<?= $r['complete'] >= 70 ? ' is-good' : ($r['complete'] >= 35 ? ' is-mid' : '') ?>" title="<?= (int) $r['complete'] ?>% of the recommended details"><span class="meter__bar"><span style="width:<?= (int) $r['complete'] ?>%"></span></span><b><?= (int) $r['complete'] ?>%</b></span>
            </td>
            <td data-label="Updated" class="hide-sm"><time datetime="<?= e(date('c', strtotime($r['updated_at']))) ?>"><?= e(time_ago($r['updated_at'])) ?></time></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="empty-row" data-ent-none hidden><?= icon('search') ?>No university matches your search.</p>
</section>

<dialog class="mdm mdm--sm" id="uni-new" aria-labelledby="uni-new-title">
  <form method="post" action="<?= e(admin_url('universities/new')) ?>">
    <?= csrf_field() ?>
    <div class="mdm__head">
      <div><h2 id="uni-new-title">Add a university</h2><p class="mdm__sub">It starts as a hidden draft. Fill it in, then publish.</p></div>
      <button class="adm-iconbtn" type="button" data-dialog-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="mdm__pad form-grid">
      <?= $this->partial('admin/partials/field', ['field' => ['type' => 'text', 'label' => 'Official name', 'help' => 'The address is made from the name — you can change it later.'], 'name' => 'name', 'value' => '', 'rule' => (require base_path('app/config/field_rules.php'))['uni_name'], 'error' => null]) ?>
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
