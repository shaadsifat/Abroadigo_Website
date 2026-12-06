<?php
/**
 * One section in the page builder (PLAN 10.4): drag handle, type icon + name, short preview,
 * background, visibility, duplicate, delete; expands inline with the section's fields.
 * Vars: $s (section state), $open (bool)
 */
use App\Services\Sections;

$def = Sections::type($s['type']);
if (!$def) {
    return;
}
$data = array_replace(Sections::defaults($s['type']), (array) ($s['data'] ?? []));
$open ??= false;
$uid = 's' . bin2hex(random_bytes(4));
$preview = (string) ($data['title'] ?? $data['eyebrow'] ?? '');
$thumbId = null;
foreach ($def['fields'] as $f) {
    if ($f['type'] === 'image' && !empty($data[$f['key']])) { $thumbId = (int) $data[$f['key']]; break; }
}
$thumb = $thumbId ? \App\Services\ImageService::picture($thumbId, 'free') : null;
$bg = $s['background'] ?? 'white';
if ($s['type'] === 'slider') {
    $nLive = count(\App\Services\SliderService::live());
    $preview = $nLive ? $nLive . ' live slide' . ($nLive === 1 ? '' : 's') . ' · managed in Home Slider' : 'No live slides — hidden on the site';
}
$fixedBg = $s['type'] === 'slider';
$visible = $s['visible'] ?? true;
?>
<article class="sec<?= $visible ? '' : ' is-hidden' ?><?= $open ? ' is-open' : '' ?>" data-sec data-type="<?= e($s['type']) ?>" data-id="<?= e((string) ($s['id'] ?? '')) ?>" data-bg="<?= e($bg) ?>" data-visible="<?= $visible ? '1' : '0' ?>" data-label="<?= e($def['label']) ?>">
  <header class="sec__head">
    <button type="button" class="sec__grip" data-sec-grip aria-label="Drag to reorder <?= e($def['label']) ?>"><?= icon('grip-vertical') ?></button>
    <button type="button" class="sec__toggle" data-sec-toggle aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= $uid ?>-body">
      <span class="sec__icon sec__icon--<?= e($bg) ?>"><?= icon($def['icon']) ?></span>
      <span class="sec__meta">
        <b class="sec__type"><?= e($def['label']) ?></b>
        <small class="sec__preview" data-sec-preview><?= $preview !== '' ? e($preview) : 'No title yet' ?></small>
      </span>
    </button>
    <?php if ($thumb): ?><img class="sec__thumb" src="<?= e($thumb['base'] . '-' . $thumb['widths'][0] . '.' . end($thumb['formats'])) ?>" alt="" loading="lazy"><?php endif; ?>
    <?php if (!empty($def['phase'])): ?><span class="pill pill--grey sec__phase" title="The public design of this section is built in phase <?= (int) $def['phase'] ?>. It is saved and shows in previews.">Phase <?= (int) $def['phase'] ?></span><?php endif; ?>
    <span class="pill pill--amber sec__hiddenpill">Hidden</span>
    <div class="sec__tools">
      <div class="sec__bg" role="radiogroup" aria-label="Background"<?= $fixedBg ? ' hidden' : '' ?>>
        <?php foreach (Sections::BACKGROUNDS as $bv => $bl): ?>
          <button type="button" role="radio" class="sec__swatch sec__swatch--<?= e($bv) ?>" data-sec-bg="<?= e($bv) ?>" aria-checked="<?= $bg === $bv ? 'true' : 'false' ?>" title="<?= e($bl) ?> background"><span class="sr-only"><?= e($bl) ?></span></button>
        <?php endforeach; ?>
      </div>
      <button type="button" class="adm-iconbtn" data-sec-eye aria-pressed="<?= $visible ? 'false' : 'true' ?>" title="<?= $visible ? 'Hide this section' : 'Show this section' ?>"><?= icon($visible ? 'eye' : 'eye-off') ?></button>
      <button type="button" class="adm-iconbtn" data-sec-dup title="Duplicate"><?= icon('copy') ?></button>
      <button type="button" class="adm-iconbtn sec__del" data-sec-del title="Delete section"><?= icon('trash-2') ?></button>
      <button type="button" class="adm-iconbtn sec__chev" data-sec-toggle tabindex="-1" aria-hidden="true"><?= icon('chevron-down') ?></button>
    </div>
  </header>
  <div class="sec__body" id="<?= $uid ?>-body" data-scope<?= $open ? '' : ' hidden' ?>>
    <?php if (!empty($def['desc'])): ?><p class="sec__desc"><?= icon('info') ?><span><?= e($def['desc']) ?><?php if (!empty($def['admin_link'])): ?> <a class="sec__desclink" href="<?= e(admin_url($def['admin_link'])) ?>">Open <?= e($def['admin_link'] === 'slider' ? 'Home Slider' : $def['admin_link']) ?> <?= icon('arrow-right', 'icon icon--xs') ?></a><?php endif; ?></span></p><?php endif; ?>
    <div class="sec__fields">
      <?php foreach ($def['fields'] as $f): ?>
        <?= $this->partial('admin/partials/sf', ['f' => $f, 'v' => $data[$f['key']] ?? null, 'tpl' => false]) ?>
      <?php endforeach; ?>
    </div>
    <details class="sec__adv">
      <summary><?= icon('settings') ?>Advanced</summary>
      <?= $this->partial('admin/partials/sf', ['f' => ['key' => '__anchor', 'label' => 'Anchor (#link)', 'type' => 'text', 'rule' => 'anchor', 'help' => 'Optional. Lets a link jump to this section.'], 'v' => $s['anchor'] ?? '', 'tpl' => false]) ?>
    </details>
  </div>
</article>
