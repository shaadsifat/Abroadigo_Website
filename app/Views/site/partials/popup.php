<?php
/**
 * Square image popup (PLAN 19.2). The <template> is inert: its image is NOT downloaded with the page.
 * popup.js clones it only shortly before showing it. ?popup_preview=ID (signed-in admins) forces one.
 */
use App\Core\Auth;
use App\Services\ImageService;
use App\Services\PopupService;
use App\Services\Sections;

if (http_response_code() !== 200 && http_response_code() !== false) { return; }
$prevId = (int) ($_GET['popup_preview'] ?? 0);
$preview = $prevId > 0 && session_status() === PHP_SESSION_ACTIVE && Auth::check();
$pop = PopupService::forPath(current_path(), $preview ? $prevId : null);
if (!$pop) { return; }
$pic = ImageService::picture((int) $pop['media_id'], 'popup_1x1', (string) $pop['alt_text']);
if (!$pic) { return; }
$img = picture($pic, ['sizes' => 'min(88vw, 480px)']);
$link = $pop['link'] ? json_decode((string) $pop['link'], true) : null;
$h = is_array($link) ? Sections::href($link) : null;
?>
<template id="popup-tpl" data-js="<?= e(asset('js/popup.js')) ?>" data-cfg="<?= e(json_encode(PopupService::clientConfig($pop, $preview))) ?>">
  <dialog class="pop" aria-label="<?= e($pop['name']) ?>">
    <?php if ($h): ?>
      <a class="pop__link" href="<?= e($h[0]) ?>"<?= $h[1] ? ' target="_blank" rel="noopener"' : '' ?> data-pop-link><?= $img ?></a>
    <?php else: ?>
      <div class="pop__media"><?= $img ?></div>
    <?php endif; ?>
    <button class="pop__close" type="button" aria-label="Close" data-pop-close><span><?= icon('x') ?></span></button>
  </dialog>
</template>
