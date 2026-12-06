<?php /** Preview-only placeholder for section types whose public design arrives in a later phase. */ ?>
<section class="section section--tight">
  <div class="container">
    <div class="sec-pending">
      <span class="icon-circle"><?= icon($def['icon'] ?? 'blocks') ?></span>
      <div>
        <p class="sec-pending__label"><?= e($def['label']) ?><?= !empty($s['data']['title']) ? ' — “' . e($s['data']['title']) . '”' : '' ?></p>
        <p>This section is saved. Its public design is built in phase <?= (int) ($def['phase'] ?? 0) ?>, so it only shows in previews for now.</p>
      </div>
    </div>
  </div>
</section>
