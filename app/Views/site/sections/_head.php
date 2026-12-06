<?php
/** Eyebrow + H2 + red bar + intro. Vars: $d, $center (bool) */
if (($d['eyebrow'] ?? '') === '' && ($d['title'] ?? '') === '' && ($d['intro'] ?? '') === '') {
    return;
}
?>
<div class="section-head<?= !empty($center) ? ' section-head--center' : '' ?>">
  <?php if (($d['eyebrow'] ?? '') !== ''): ?><p class="eyebrow" data-reveal><?= e($d['eyebrow']) ?></p><?php endif; ?>
  <?php if (($d['title'] ?? '') !== ''): ?><h2 data-reveal style="--d:1"><?= e($d['title']) ?></h2><span class="bar" data-reveal></span><?php endif; ?>
  <?php if (($d['intro'] ?? '') !== ''): ?><p data-reveal style="--d:2"><?= nl2br(e($d['intro'])) ?></p><?php endif; ?>
</div>
