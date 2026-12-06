<?php
/** Shown only when JavaScript is off and a lead form fails validation (JS shows inline errors instead). */
$this->layout('site/layout', []);
?>
<section class="page-hero">
  <div class="container container--narrow">
    <p class="eyebrow">Almost there</p>
    <h1>Please check the form</h1>
    <ul class="form-errors">
      <?php foreach ($errors as $msg): ?><li><?= icon('circle-alert', 'icon icon--sm') ?><?= e($msg) ?></li><?php endforeach; ?>
    </ul>
    <div class="btn-row">
      <a class="btn btn-primary" href="<?= e($back) ?>"><?= icon('arrow-left') ?> Go back to the form</a>
      <a class="btn btn-whatsapp" href="<?= e(wa_link("Hi Abroadigo, I'd like free guidance about studying in Malaysia.")) ?>" target="_blank" rel="noopener"><span class="wa-dot"><?= brand_icon('whatsapp') ?></span>Chat on WhatsApp</a>
    </div>
  </div>
</section>
