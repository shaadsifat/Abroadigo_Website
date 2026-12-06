<?php
/**
 * Image field with the PLAN 12.2 info box. Stores a media id; media.js opens the
 * picker → crop modal and fills the hidden input. Vars: $field (needs 'slot'), $name, $value, $error, $id
 */
use App\Services\ImageService;

$slot = ImageService::slot($field['slot']);
$mediaId = (int) $value;
$preview = null;
if ($mediaId) {
    $pic = ImageService::picture($mediaId, $field['slot']);
    if ($pic) {
        $mid = $pic['widths'][(int) floor((count($pic['widths']) - 1) / 2)];
        $preview = ['src' => $pic['base'] . '-' . $mid . '.' . end($pic['formats']), 'alt' => $pic['alt']];
    }
}
$ratio = $slot['ratio'] ? $slot['ratio'][0] . ':' . $slot['ratio'][1] : 'free';
if ($slot['ratio'] === [1200, 630]) {
    $ratio = '1.91:1';
}
$shape = !$slot['ratio'] ? 'any shape' : ($slot['ratio'][0] > $slot['ratio'][1] ? 'landscape' : ($slot['ratio'][0] < $slot['ratio'][1] ? 'portrait' : 'square'));
$maxMb = (int) config('media.max_upload_mb', 10);
$widthsText = count($slot['widths']) === 1 ? 'width ' . (int) $slot['widths'][0] . ' px' : 'widths ' . (int) $slot['widths'][0] . '–' . (int) end($slot['widths']) . ' px';
$tipId = $id . '-tip';
?>
<div class="field<?= $error ? ' has-error' : '' ?><?= !empty($wrapClass) ? ' ' . e($wrapClass) : '' ?>"<?= $wrapAttrs ?? '' ?>>
  <div class="field__labelrow">
    <span class="field__label" id="<?= e($id) ?>-label"><?= e($field['label']) ?></span>
    <span class="tip" data-tip-wrap>
      <button type="button" class="tip__btn" aria-label="About this image" aria-describedby="<?= e($tipId) ?>" aria-expanded="false"><?= icon('info') ?></button>
      <span class="tip__bubble" role="tooltip" id="<?= e($tipId) ?>">
        <strong><?= e($slot['label']) ?></strong>
        Ratio: <b><?= e($ratio) ?></b> (<?= e($shape) ?>)<br>
        Minimum: <b><?= (int) $slot['min'][0] ?> × <?= (int) $slot['min'][1] ?> px</b> · Recommended: <?= (int) $slot['rec'][0] ?> × <?= (int) $slot['rec'][1] ?> px<br>
        Upload: JPG, PNG, WEBP, AVIF, GIF · max <?= $maxMb ?> MB<br>
        <span class="tip__why">Shown on the site as <?= $slot['kind'] === 'social' ? 'JPG (social networks need it)' : 'AVIF (WebP fallback)' ?>, <?= e($widthsText) ?>, auto-optimised.</span>
      </span>
    </span>
  </div>
  <div class="if" data-image-field data-slot="<?= e($field['slot']) ?>" role="group" aria-labelledby="<?= e($id) ?>-label">
    <input type="hidden"<?= $name !== '' ? ' name="' . e($name) . '"' : '' ?> data-v value="<?= $mediaId ?: '' ?>">
    <div class="if__preview<?= $preview ? '' : ' is-empty' ?>" style="aspect-ratio:<?= $slot['ratio'] ? (int) $slot['ratio'][0] . ' / ' . (int) $slot['ratio'][1] : '16 / 9' ?>">
      <?php if ($preview): ?><img src="<?= e($preview['src']) ?>" alt="<?= e($preview['alt']) ?>"><?php else: ?><?= icon('image') ?><?php endif; ?>
    </div>
    <div>
      <ul class="if__info">
        <li><b>Ratio:</b> <?= e($ratio) ?> (<?= e($shape) ?>) · <b>Minimum:</b> <?= (int) $slot['min'][0] ?> × <?= (int) $slot['min'][1] ?> px · <b>Recommended:</b> <?= (int) $slot['rec'][0] ?> × <?= (int) $slot['rec'][1] ?> px</li>
        <li><b>Upload:</b> JPG, PNG, WEBP, AVIF, GIF · max <?= $maxMb ?> MB</li>
        <li><b>Shown on site as:</b> <?= $slot['kind'] === 'social' ? 'JPG' : 'AVIF (WebP fallback)' ?>, <?= e($widthsText) ?>, auto-optimised</li>
        <?php if (!empty($slot['tip'])): ?><li><b>Tip:</b> <?= e($slot['tip']) ?></li><?php endif; ?>
      </ul>
      <div class="if__btns">
        <button class="btn btn--secondary btn--sm" type="button" data-if-choose><?= icon($mediaId ? 'refresh-cw' : 'image') ?><?= $mediaId ? 'Change image' : 'Choose image' ?></button>
        <button class="btn btn--ghost btn--sm" type="button" data-if-remove<?= $mediaId ? '' : ' hidden' ?>><?= icon('x') ?>Remove</button>
      </div>
      <?php if (!empty($field['help'])): ?><p class="field__help" style="margin-top:10px"><?= e($field['help']) ?></p><?php endif; ?>
      <?php if ($error): ?><p class="field__error"><?= icon('circle-alert') ?><?= e($error) ?></p><?php endif; ?>
    </div>
  </div>
</div>
