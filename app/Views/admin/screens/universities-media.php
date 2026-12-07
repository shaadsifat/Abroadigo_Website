<?php
/** Photos & logos: one tile per university with its logo + card photo. Each change saves at once (media.js picker → crop). */
use App\Services\ImageService;
use App\Services\SiteData;

$this->layout('admin/layout', [
    'title'       => 'Photos & logos',
    'description' => 'Add a logo and a student photo for every university. They appear on the home page ribbon, the universities page and each university card.',
    'active'      => 'universities',
    'crumbs'      => [['Universities', admin_url('universities')], ['Photos & logos', null]],
]);
$n = count($rows);
$logos = count(array_filter($rows, static fn ($r) => $r['logo_media_id']));
$photos = count(array_filter($rows, static fn ($r) => $r['card_media_id'] || $r['cover_media_id']));
$prev = static function (?int $id, string $slot): ?string {
    if (!$id || !($p = ImageService::picture($id, $slot))) { return null; }
    return $p['base'] . '-' . $p['widths'][(int) floor((count($p['widths']) - 1) / 2)] . '.' . end($p['formats']);
};
$logoSlot = ImageService::slot('uni_logo');
$cardSlot = ImageService::slot('uni_card');
?>
<?php $this->start('head'); ?>
<link rel="stylesheet" href="/assets/admin/vendor/cropper.min.css">
<?php $this->stop(); ?>
<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="/" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">View home page</span></a>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>Every change here <b>saves straight away</b>. Click a tile, upload, crop, done.</p>
  <h3>Photos</h3>
  <p>Use your own photos of students at that campus (or photos the university gave you permission to use). Never copy photos from university websites or Google. Keep every head fully inside the crop.</p>
  <h3>Logos</h3>
  <p>Only with the university's permission. A transparent PNG looks best. Until a logo is added, the site shows the university's initials.</p>
<?php $this->stop(); ?>

<div class="umed-top card">
  <div class="umed-prog" data-umed-prog="logos">
    <span class="umed-prog__ic"><?= icon('badge-check') ?></span>
    <div><b><span data-n><?= $logos ?></span> of <?= $n ?> logos</b><span class="umed-prog__bar"><i style="width:<?= $n ? round($logos / $n * 100) : 0 ?>%"></i></span></div>
  </div>
  <div class="umed-prog" data-umed-prog="photos">
    <span class="umed-prog__ic umed-prog__ic--red"><?= icon('image') ?></span>
    <div><b><span data-n><?= $photos ?></span> of <?= $n ?> photos</b><span class="umed-prog__bar"><i style="width:<?= $n ? round($photos / $n * 100) : 0 ?>%"></i></span></div>
  </div>
  <div class="umed-specs">
    <p><?= icon('image') ?><span><b>Photo:</b> 16:9 landscape · min <?= (int) $cardSlot['min'][0] ?> × <?= (int) $cardSlot['min'][1] ?> px · recommended <?= (int) $cardSlot['rec'][0] ?> × <?= (int) $cardSlot['rec'][1] ?> px</span></p>
    <p><?= icon('badge-check') ?><span><b>Logo:</b> square · min <?= (int) $logoSlot['min'][0] ?> × <?= (int) $logoSlot['min'][1] ?> px · transparent PNG best</span></p>
    <p><?= icon('upload') ?><span>JPG, PNG, WEBP, AVIF, GIF · max <?= (int) config('media.max_upload_mb', 10) ?> MB · shown as AVIF with WebP fallback</span></p>
  </div>
  <div class="segtabs umed-filter" role="tablist">
    <button class="segtabs__a is-on" type="button" data-umed-filter="all">All <span><?= $n ?></span></button>
    <button class="segtabs__a" type="button" data-umed-filter="missing">Missing something</button>
  </div>
</div>

<ul class="umed" data-umed>
  <?php foreach ($rows as $r):
    $logo = $prev($r['logo_media_id'] ? (int) $r['logo_media_id'] : null, 'uni_logo');
    $card = $prev($r['card_media_id'] ? (int) $r['card_media_id'] : null, 'uni_card');
    $cover = !$card && $r['cover_media_id'] ? $prev((int) $r['cover_media_id'], 'uni_cover') : null;
    $mono = SiteData::monogram($r);
  ?>
    <li class="umed__item card" data-umed-item data-id="<?= (int) $r['id'] ?>" data-complete="<?= ($logo && ($card || $cover)) ? 1 : 0 ?>">
      <div class="umed__photo" data-image-field data-slot="uni_card" data-umed-field="card">
        <input type="hidden" data-v value="<?= (int) $r['card_media_id'] ?: '' ?>">
        <button type="button" class="if__preview umed__pv<?= ($card || $cover) ? '' : ' is-empty' ?>" data-if-choose aria-label="<?= $card ? 'Change' : 'Add' ?> photo for <?= e($r['name']) ?>">
          <?php if ($card || $cover): ?><img src="<?= e($card ?: $cover) ?>" alt=""><?php else: ?><span class="umed__add"><?= icon('image-plus') ?>Add student photo</span><?php endif; ?>
        </button>
        <?php if ($cover && !$card): ?><span class="umed__note">Using the cover photo</span><?php endif; ?>
        <button type="button" class="umed__rm" data-if-remove aria-label="Remove photo"<?= $r['card_media_id'] ? '' : ' hidden' ?>><?= icon('x') ?></button>
      </div>
      <div class="umed__row">
        <div class="umed__logo" data-image-field data-slot="uni_logo" data-umed-field="logo">
          <input type="hidden" data-v value="<?= (int) $r['logo_media_id'] ?: '' ?>">
          <button type="button" class="if__preview umed__lg<?= $logo ? '' : ' is-empty' ?>" data-if-choose aria-label="<?= $logo ? 'Change' : 'Add' ?> logo for <?= e($r['name']) ?>">
            <?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php else: ?><span class="umed__mono"><?= e($mono) ?></span><?php endif; ?>
          </button>
          <button type="button" class="umed__rm umed__rm--sm" data-if-remove aria-label="Remove logo"<?= $logo ? '' : ' hidden' ?>><?= icon('x') ?></button>
        </div>
        <div class="umed__text">
          <a href="<?= e(admin_url('universities/' . (int) $r['id'])) ?>"><b><?= e($r['name']) ?></b></a>
          <small><?= icon('map-pin', 'icon icon--xs') ?><?= e($r['city'] ? SiteData::location($r) : 'City not set') ?><?= $r['status'] !== 'published' ? ' · Draft' : '' ?></small>
          <span class="umed__chips">
            <span class="umed__chip<?= $logo ? ' is-ok' : '' ?>" data-chip="logo"><?= icon($logo ? 'check' : 'minus') ?>Logo</span>
            <span class="umed__chip<?= ($card || $cover) ? ' is-ok' : '' ?>" data-chip="card"><?= icon(($card || $cover) ? 'check' : 'minus') ?>Photo</span>
          </span>
        </div>
      </div>
    </li>
  <?php endforeach; ?>
</ul>

<?= $this->partial('admin/partials/editor-dialogs', ['links' => []]) ?>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/cropper.min.js"></script>
<script src="<?= e(asset('admin/js/media.js')) ?>"></script>
<script src="<?= e(asset('admin/js/entities-admin.js')) ?>"></script>
<?php $this->stop(); ?>
