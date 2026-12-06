<?php
use App\Services\Sections;

$isNew = !$p['id'];
$this->layout('admin/layout', [
    'title'       => $isNew ? 'New popup' : $p['name'],
    'description' => 'One square image, one link. Shown over the site with your rules.',
    'active'      => 'popups',
    'crumbs'      => [['Popups', admin_url('popups')], [$isNew ? 'New popup' : $p['name'], null]],
]);
$dt = static fn ($v) => $v ? str_replace(' ', 'T', substr((string) $v, 0, 16)) : '';
$seg = static function (string $name, array $opts, string $cur, string $cls = '') {
    $h = '<fieldset class="seg ' . $cls . '"><legend class="sr-only">' . e($name) . '</legend>';
    foreach ($opts as $v => [$label, $ic]) {
        $h .= '<label><input type="radio" name="' . e($name) . '" value="' . e($v) . '"' . ($cur === $v ? ' checked' : '') . '><span>' . icon($ic) . e($label) . '</span></label>';
    }
    return $h . '</fieldset>';
};
$rules = Sections::rules();
$ctr = $p['impressions'] > 0 ? number_format($p['clicks'] / $p['impressions'] * 100, 1) . '%' : '—';
?>
<?php $this->start('actions'); ?>
  <?php if (!$isNew): ?><a class="btn btn--secondary" href="/?popup_preview=<?= (int) $p['id'] ?>" target="_blank" rel="noopener"><?= icon('eye') ?>Preview on home page</a><?php endif; ?>
  <button class="btn btn--primary" type="submit" form="pop-form"><?= icon('check') ?><?= $isNew ? 'Create popup' : 'Save popup' ?></button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>The whole image is one link. Put any text <b>inside</b> the image, and repeat it in the alt text for screen readers and Google.</p>
  <h3>Triggers</h3>
  <p><b>After X seconds</b> is the safest choice. <b>Exit intent</b> works on computers only (phones fall back to a delay).</p>
  <h3>How often</h3>
  <p>“Once every 3 days” is a good balance. Visitors who close it are not bothered again until then.</p>
<?php $this->stop(); ?>

<form id="pop-form" class="pop-form pe-grid" novalidate>
  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
  <input type="hidden" name="link" value="">
  <div>
    <section class="card">
      <header class="card__head"><div><h2 class="card__title">Image &amp; link</h2></div></header>
      <div class="form-grid">
        <div data-err-for="name">
          <?= $this->partial('admin/partials/field', ['field' => ['key' => 'name', 'label' => 'Name (only admins see it)', 'type' => 'text', 'help' => 'e.g. “January 2027 intake”.'],
              'value' => $p['name'], 'rule' => ['label' => 'Name', 'chars' => [8, 50], 'words' => [2, 8], 'max' => 80, 'tip' => 'A short internal name so you can find it in the list.'], 'name' => 'name', 'error' => null]) ?>
        </div>
        <div data-err-for="media_id">
          <?= $this->partial('admin/partials/image-field', ['field' => ['slot' => 'popup_1x1', 'label' => 'Square image (required)'], 'name' => 'media_id', 'value' => $p['media_id'], 'error' => null, 'id' => 'pop-img']) ?>
        </div>
        <div data-err-for="alt_text">
          <?= $this->partial('admin/partials/field', ['field' => ['key' => 'alt_text', 'label' => 'Alt text (required)', 'type' => 'textarea', 'help' => 'Describe the image and any words written in it.'],
              'value' => $p['alt_text'], 'rule' => $rules['alt_text'], 'name' => 'alt_text', 'error' => null]) ?>
        </div>
        <div class="field" data-err-for="link">
          <div class="field__labelrow"><span class="field__label">Link</span></div>
          <?= $this->partial('admin/partials/link-control', ['link' => $p['link'], 'id' => 'pop-link']) ?>
          <p class="field__help">Clicking anywhere on the image opens this link.</p>
        </div>
      </div>
    </section>

    <section class="card">
      <header class="card__head"><div><h2 class="card__title">Where &amp; when</h2></div></header>
      <div class="form-grid">
        <div class="field" data-err-for="target_pages">
          <div class="field__labelrow"><span class="field__label">Show on</span></div>
          <?= $seg('target_mode', ['all' => ['All pages', 'globe'], 'home' => ['Home only', 'house'], 'include' => ['Selected pages', 'list-checks'], 'exclude' => ['All except…', 'ban']], $p['target_mode'], 'seg--4') ?>
          <div class="page-picks" data-pop-pages<?= in_array($p['target_mode'], ['include', 'exclude'], true) ? '' : ' hidden' ?> style="margin-top:10px">
            <?php foreach ($pages as $pg): $path = '/' . $pg['slug']; $off = in_array($pg['slug'], $excluded, true); ?>
              <label class="check"><input type="checkbox" name="target_pages[]" value="<?= e($path) ?>"<?= in_array($path, $p['target_pages'], true) ? ' checked' : '' ?><?= $off ? ' disabled' : '' ?>><span class="check__box"><?= icon('check') ?></span><?= e($pg['title']) ?> <span class="muted"><?= e($path) ?><?= $off ? ' · never shows popups' : '' ?></span></label>
            <?php endforeach; ?>
          </div>
          <p class="field__help">Never shown on <?= e(implode(', ', array_map(static fn ($s) => '/' . $s, $excluded))) ?> or the 404 page.</p>
        </div>
        <div class="field">
          <div class="field__labelrow"><span class="field__label">Device</span></div>
          <?= $seg('device', ['all' => ['All devices', 'monitor-smartphone'], 'mobile' => ['Phones only', 'smartphone'], 'desktop' => ['Computers only', 'monitor']], $p['device'], 'seg--3') ?>
        </div>
        <div class="field" data-err-for="trigger_value">
          <div class="field__labelrow"><span class="field__label">Show it</span></div>
          <?= $seg('trigger_type', ['delay' => ['After a delay', 'timer'], 'scroll' => ['After scrolling', 'mouse'], 'exit' => ['On exit intent', 'log-out']], $p['trigger_type'], 'seg--3') ?>
          <div class="inline-num" data-pop-tv style="margin-top:10px"<?= $p['trigger_type'] === 'exit' ? ' hidden' : '' ?>>
            <input class="input" type="number" name="trigger_value" min="1" max="120" value="<?= (int) ($p['trigger_value'] ?: 6) ?>" aria-label="Trigger value">
            <span data-pop-tv-unit><?= $p['trigger_type'] === 'scroll' ? '% of the page scrolled' : 'seconds after the page opens' ?></span>
          </div>
          <p class="field__help">Phones always wait at least 5 seconds or 30% scroll.</p>
        </div>
        <div class="field" data-err-for="frequency_days">
          <div class="field__labelrow"><span class="field__label">How often</span></div>
          <?= $seg('frequency', ['always' => ['Every page view', 'repeat'], 'session' => ['Once per visit', 'clock'], 'days' => ['Every few days', 'calendar'], 'once' => ['Only once', 'circle-check']], $p['frequency'], 'seg--4') ?>
          <div class="inline-num" data-pop-days style="margin-top:10px"<?= $p['frequency'] === 'days' ? '' : ' hidden' ?>>
            <span>Once every</span><input class="input" type="number" name="frequency_days" min="1" max="365" value="<?= (int) ($p['frequency_days'] ?: 3) ?>" aria-label="Days"><span>days</span>
          </div>
        </div>
        <div class="sl-dates">
          <div class="field" data-err-for="starts_at">
            <div class="field__labelrow"><label class="field__label" for="pop-from">Show from</label></div>
            <input class="input" type="datetime-local" id="pop-from" name="starts_at" value="<?= e($dt($p['starts_at'])) ?>">
          </div>
          <div class="field" data-err-for="ends_at">
            <div class="field__labelrow"><label class="field__label" for="pop-until">Show until</label></div>
            <input class="input" type="datetime-local" id="pop-until" name="ends_at" value="<?= e($dt($p['ends_at'])) ?>">
          </div>
          <p class="field__help sl-dates__help">Leave empty to run until you switch it off. Bangladesh time.</p>
        </div>
      </div>
    </section>
  </div>

  <aside class="pe-grid__side">
    <section class="card">
      <div class="form-grid">
        <label class="switch"><input type="checkbox" name="is_active" value="1"<?= $p['is_active'] ? ' checked' : '' ?>><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>Active</label>
        <div class="field">
          <div class="field__labelrow"><label class="field__label" for="pop-prio">Priority</label></div>
          <input class="input" type="number" id="pop-prio" name="priority" min="-999" max="999" value="<?= (int) $p['priority'] ?>">
          <p class="field__help">When two popups could show, the higher number wins.</p>
        </div>
        <div class="pop-pv" aria-hidden="true">
          <div class="pop-pv__page"><span></span><span></span><span></span><span></span><span></span></div>
          <div class="pop-pv__card" data-pop-pv><?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt=""><?php else: ?><?= icon('image') ?><?php endif; ?><span class="pop-pv__x"><?= icon('x') ?></span></div>
        </div>
        <?php if (!$isNew): ?>
          <dl class="pop-stats">
            <div><dt>Seen</dt><dd><?= number_format((int) $p['impressions']) ?></dd></div>
            <div><dt>Clicks</dt><dd><?= number_format((int) $p['clicks']) ?></dd></div>
            <div><dt>Click rate</dt><dd><?= e($ctr) ?></dd></div>
            <div><dt>Closed</dt><dd><?= number_format((int) $p['dismissals']) ?></dd></div>
          </dl>
        <?php endif; ?>
      </div>
    </section>
    <?php if (!$isNew): ?>
      <button class="btn btn--ghost sl-del" type="submit" form="pop-del" style="margin-top:12px" data-pop-delete><?= icon('trash-2') ?><span>Delete popup</span></button>
    <?php endif; ?>
  </aside>
</form>

<?php if (!$isNew): ?>
  <form id="pop-del" method="post" action="<?= e(admin_url('popups/' . $p['id'] . '/delete')) ?>" hidden><?= csrf_field() ?></form>
<?php endif; ?>

<template id="pe-link-options">
  <option value="none">No link</option>
  <option value="wa">WhatsApp chat (pre-filled message)…</option>
  <option value="url">Custom web address…</option>
  <?php foreach ($links as $group => $opts): ?>
    <optgroup label="<?= e($group) ?>"><?php foreach ($opts as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></optgroup>
  <?php endforeach; ?>
</template>
<script type="application/json" id="pop-link-data"><?= json_encode($p['link'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>

<?= $this->partial('admin/partials/media-modal') ?>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/cropper.min.js"></script>
<script src="<?= e(asset('admin/js/media.js')) ?>"></script>
<script src="<?= e(asset('admin/js/link-picker.js')) ?>"></script>
<script src="<?= e(asset('admin/js/popups-admin.js')) ?>"></script>
<?php $this->stop(); ?>
