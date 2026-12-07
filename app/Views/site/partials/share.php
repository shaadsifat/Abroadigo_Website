<?php
/** Share links - plain links, no third-party scripts (PLAN 6.12). Vars: $url (absolute), $title */
$t = rawurlencode($title . ' ' . $url);
?>
<div class="share">
  <span class="share__label">Share</span>
  <a class="share__btn share__btn--wa" href="https://wa.me/?text=<?= e($t) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><?= brand_icon('whatsapp') ?></a>
  <a class="share__btn share__btn--fb" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($url)) ?>" target="_blank" rel="noopener" aria-label="Share on Facebook"><?= brand_icon('facebook') ?></a>
  <button class="share__btn" type="button" data-copy="<?= e($url) ?>" aria-label="Copy link"><?= icon('link') ?><span class="share__done" data-copy-done role="status" aria-live="polite"></span></button>
</div>
