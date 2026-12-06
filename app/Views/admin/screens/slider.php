<?php
use App\Services\Sections;

$this->layout('admin/layout', [
    'title'       => 'Home Slider',
    'description' => 'The full-width banner images at the top of the home page.',
    'active'      => 'slider',
    'crumbs'      => [['Home Slider', null]],
]);
$stateLabel = ['live' => ['Live', 'green'], 'scheduled' => ['Scheduled', 'blue'], 'ended' => ['Ended', 'grey'], 'hidden' => ['Hidden', 'amber']];
$live = array_values(array_filter($slides, static fn ($s) => $s['state'] === 'live'));
$client = array_map(static fn ($s) => [
    'id' => (int) $s['id'], 'desktop' => (int) $s['desktop_media_id'], 'mobile' => (int) $s['mobile_media_id'],
    'thumb' => $s['thumb'], 'mthumb' => $s['mthumb'], 'alt' => $s['alt_text'], 'link' => $s['link'],
    'starts' => $s['starts_at'] ? str_replace(' ', 'T', substr($s['starts_at'], 0, 16)) : '',
    'ends' => $s['ends_at'] ? str_replace(' ', 'T', substr($s['ends_at'], 0, 16)) : '',
    'visible' => (bool) $s['is_visible'],
], $slides);
$altRule = Sections::rules()['alt_text'];
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--secondary" href="/" target="_blank" rel="noopener"><?= icon('external-link') ?>View home page</a>
  <?php if (count($slides) < $max): ?><button class="btn btn--primary" type="button" data-sl-new><?= icon('plus') ?>Add slide</button><?php endif; ?>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>The slider shows <b>images only</b> — no text is drawn over them. Whatever you design inside the banner is what visitors see.</p>
  <h3>Alt text matters</h3>
  <p>Search engines and screen readers can’t read words inside an image. Describe the photo <b>and</b> any words written in the banner.</p>
  <h3>Campaigns</h3>
  <p>Use <b>Show from / Show until</b> for intake offers. Slides switch on and off by themselves at those times.</p>
<?php $this->stop(); ?>

<div class="alert alert--info sl-info">
  <?= icon('info') ?>
  <div>
    <strong>Every slide has the same shape, so the page never jumps.</strong>
    Desktop banners are cropped to <b>8:3</b> (recommended <b>1920 × 720 px</b>), phone versions to <b>4:5</b> (<b>1080 × 1350 px</b>).
    Upload JPG, PNG, WEBP, AVIF or GIF (max <?= (int) config('media.max_upload_mb', 10) ?> MB) — the site converts them to AVIF automatically.
    Text inside a wide banner becomes tiny on phones, so add a mobile image when your banner has words in it.
  </div>
</div>

<section class="card card--flush sl-card">
  <header class="card__head card__head--bordered">
    <div><h2 class="card__title">Slides</h2><p class="card__sub"><?= count($slides) ?> of <?= $max ?> · <?= count($live) ?> live now · drag to reorder (slide 1 loads first)</p></div>
  </header>
  <?php if (!$slides): ?>
    <div class="empty">
      <span class="empty__icon"><?= icon('image') ?></span>
      <h3>No slides yet</h3>
      <p>While the slider is empty it is hidden, and the welcome section moves to the top of the home page.</p>
      <button class="btn btn--primary" type="button" data-sl-new style="margin-top:16px"><?= icon('plus') ?>Add the first slide</button>
    </div>
  <?php else: ?>
    <ol class="sl-row" id="sl-row">
      <?php foreach ($slides as $i => $s): [$lbl, $tone] = $stateLabel[$s['state']]; ?>
        <li class="sl-tile" data-id="<?= (int) $s['id'] ?>">
          <button class="sl-tile__open" type="button" data-sl-edit="<?= (int) $s['id'] ?>" aria-label="Edit slide <?= $i + 1 ?>: <?= e($s['alt_text']) ?>">
            <span class="sl-tile__img"><?php if ($s['thumb']): ?><img src="<?= e($s['thumb']) ?>" alt="" loading="lazy"><?php else: ?><?= icon('image') ?><?php endif; ?></span>
            <span class="sl-tile__n" data-sl-n><?= $i + 1 ?></span>
            <span class="sl-tile__meta">
              <span class="sl-tile__alt"><?= e($s['alt_text']) ?></span>
              <span class="sl-tile__facts">
                <span class="pill pill--<?= $tone ?>"><?= e($lbl) ?></span>
                <?php if ($s['mthumb']): ?><span class="pill pill--neutral" title="Has a separate phone image"><?= icon('smartphone', 'icon icon--xs') ?>Mobile</span><?php endif; ?>
                <?php if ($s['link']['type'] !== 'none'): ?><span class="pill pill--neutral" title="Whole slide is a link"><?= icon('link', 'icon icon--xs') ?>Link</span><?php endif; ?>
                <span class="sl-tile__clicks"><?= number_format((int) $s['clicks']) ?> clicks</span>
              </span>
              <?php if ($s['small']): ?><span class="sl-tile__warn"><?= icon('triangle-alert', 'icon icon--xs') ?>Low resolution — upload a 1920 × 720 px banner</span><?php endif; ?>
            </span>
          </button>
          <span class="sl-tile__grip" aria-hidden="true" title="Drag to reorder"><?= icon('grip-vertical') ?></span>
        </li>
      <?php endforeach; ?>
      <?php if (count($slides) < $max): ?>
        <li class="sl-add"><button type="button" data-sl-new><span><?= icon('plus') ?></span>Add slide</button></li>
      <?php endif; ?>
    </ol>
  <?php endif; ?>
</section>

<div class="sl-grid">
  <section class="card">
    <header class="card__head"><div><h2 class="card__title">Live preview</h2><p class="card__sub">What visitors see right now, on a computer and on a phone.</p></div></header>
    <?php if (!$live): ?>
      <p class="muted">No live slides — the slider is hidden on the site.</p>
    <?php else: ?>
      <div class="sl-pv" data-sl-pv>
        <div class="sl-pv__desk">
          <div class="sl-pv__bar"><i></i><i></i><i></i><span>abroadigo.com</span></div>
          <div class="sl-pv__screen" style="aspect-ratio:8/3">
            <?php foreach ($live as $k => $s): ?><img src="<?= e((string) $s['thumb']) ?>" alt=""<?= $k ? '' : ' class="is-on"' ?>><?php endforeach; ?>
          </div>
          <div class="sl-pv__ghost"><span></span><span></span><span></span></div>
        </div>
        <div class="sl-pv__phone">
          <div class="sl-pv__notch"></div>
          <div class="sl-pv__screen" style="aspect-ratio:<?= $live[0]['mthumb'] ? '4/5' : '8/3' ?>">
            <?php foreach ($live as $k => $s): ?><img src="<?= e((string) ($s['mthumb'] ?: $s['thumb'])) ?>" alt=""<?= $k ? '' : ' class="is-on"' ?>><?php endforeach; ?>
          </div>
          <div class="sl-pv__ghost"><span></span><span></span></div>
        </div>
      </div>
      <div class="sl-pv__dots" data-sl-pvdots><?php foreach ($live as $k => $s): ?><button type="button" aria-label="Show slide <?= $k + 1 ?>"<?= $k ? '' : ' aria-current="true"' ?>></button><?php endforeach; ?></div>
    <?php endif; ?>
  </section>

  <form class="card sl-settings" method="post" action="<?= e(admin_url('slider/settings')) ?>">
    <?= csrf_field() ?>
    <header class="card__head"><div><h2 class="card__title">Slider settings</h2><p class="card__sub">Apply to every slide.</p></div></header>
    <div class="form-grid">
      <label class="switch"><input type="checkbox" name="autoplay" value="1"<?= $settings['autoplay'] ? ' checked' : '' ?>><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>Play automatically</label>
      <div class="field">
        <div class="field__labelrow"><label class="field__label" for="sl-int">Time per slide</label></div>
        <div class="select">
          <select class="input" id="sl-int" name="interval"><?php for ($s = 3; $s <= 10; $s++): ?><option value="<?= $s ?>"<?= $settings['interval'] === $s ? ' selected' : '' ?>><?= $s ?> seconds<?= $s === 5 ? ' (recommended)' : '' ?></option><?php endfor; ?></select>
          <?= icon('chevrons-up-down', 'icon select__icon') ?>
        </div>
        <p class="field__help">Autoplay always pauses on hover and for visitors who prefer less motion.</p>
      </div>
      <fieldset class="seg">
        <legend class="field__label">Transition</legend>
        <label><input type="radio" name="transition" value="slide"<?= $settings['transition'] === 'slide' ? ' checked' : '' ?>><span><?= icon('arrow-right') ?>Slide</span></label>
        <label><input type="radio" name="transition" value="fade"<?= $settings['transition'] === 'fade' ? ' checked' : '' ?>><span><?= icon('sparkles') ?>Fade</span></label>
      </fieldset>
      <label class="switch"><input type="checkbox" name="arrows" value="1"<?= $settings['arrows'] ? ' checked' : '' ?>><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>Show arrows (computers)</label>
      <label class="switch"><input type="checkbox" name="dots" value="1"<?= $settings['dots'] ? ' checked' : '' ?>><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>Show dots</label>
      <div><button class="btn btn--primary" type="submit"><?= icon('check') ?>Save settings</button></div>
    </div>
  </form>
</div>

<!-- Slide drawer -->
<div class="adm-drawer-backdrop md-panel-backdrop" id="sl-backdrop" hidden></div>
<aside class="md-panel sl-panel" id="sl-panel" aria-labelledby="sl-panel-title" hidden>
  <div class="md-panel__head">
    <h2 id="sl-panel-title">Slide</h2>
    <button class="adm-iconbtn" type="button" data-sl-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <form class="md-panel__body" id="sl-form" novalidate>
    <input type="hidden" name="id" value="">
    <input type="hidden" name="link" value="">
    <div data-err-for="desktop_media_id">
      <?= $this->partial('admin/partials/image-field', ['field' => ['slot' => 'hero_slide', 'label' => 'Desktop banner (required)'], 'name' => 'desktop_media_id', 'value' => null, 'error' => null, 'id' => 'sl-desk']) ?>
    </div>
    <div data-err-for="mobile_media_id">
      <?= $this->partial('admin/partials/image-field', ['field' => ['slot' => 'hero_slide_mobile', 'label' => 'Phone version (optional)', 'help' => 'Phones (under 768 px wide) get this image instead of the desktop banner.'], 'name' => 'mobile_media_id', 'value' => null, 'error' => null, 'id' => 'sl-mob']) ?>
    </div>
    <div data-err-for="alt_text">
      <?= $this->partial('admin/partials/field', ['field' => ['key' => 'alt_text', 'label' => 'Alt text (required)', 'type' => 'textarea',
          'help' => 'Describe the image AND any text written in the banner. 30–125 characters.'], 'value' => '', 'rule' => $altRule, 'name' => 'alt_text', 'error' => null]) ?>
    </div>
    <div class="field" data-err-for="link">
      <div class="field__labelrow"><span class="field__label">Link</span></div>
      <?= $this->partial('admin/partials/link-control', ['link' => Sections::emptyLink(), 'id' => 'sl-link']) ?>
      <p class="field__help">When set, the whole slide is clickable.</p>
    </div>
    <div class="sl-dates">
      <div class="field" data-err-for="starts_at">
        <div class="field__labelrow"><label class="field__label" for="sl-from">Show from</label></div>
        <input class="input" type="datetime-local" id="sl-from" name="starts_at">
      </div>
      <div class="field" data-err-for="ends_at">
        <div class="field__labelrow"><label class="field__label" for="sl-until">Show until</label></div>
        <input class="input" type="datetime-local" id="sl-until" name="ends_at">
      </div>
      <p class="field__help sl-dates__help">Leave empty to show it all the time. Times are Bangladesh time.</p>
    </div>
    <label class="switch"><input type="checkbox" name="is_visible" value="1" checked><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>Visible on the site</label>
    <div class="sl-panel__foot">
      <button class="btn btn--ghost sl-del" type="button" data-sl-delete hidden><?= icon('trash-2') ?><span>Delete</span></button>
      <span style="flex:1"></span>
      <button class="btn btn--secondary" type="button" data-sl-close>Cancel</button>
      <button class="btn btn--primary" type="submit"><?= icon('check') ?>Save slide</button>
    </div>
  </form>
</aside>

<template id="pe-link-options">
  <option value="none">No link</option>
  <option value="wa">WhatsApp chat (pre-filled message)…</option>
  <option value="url">Custom web address…</option>
  <?php foreach ($links as $group => $opts): ?>
    <optgroup label="<?= e($group) ?>"><?php foreach ($opts as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></optgroup>
  <?php endforeach; ?>
</template>
<script type="application/json" id="sl-data"><?= json_encode($client, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>

<?= $this->partial('admin/partials/media-modal') ?>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/cropper.min.js"></script>
<script src="/assets/admin/vendor/sortable.min.js"></script>
<script src="<?= e(asset('admin/js/media.js')) ?>"></script>
<script src="<?= e(asset('admin/js/link-picker.js')) ?>"></script>
<script src="<?= e(asset('admin/js/slider-admin.js')) ?>"></script>
<?php $this->stop(); ?>
