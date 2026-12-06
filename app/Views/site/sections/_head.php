<?php
/** Eyebrow + H2 + red bar + intro. Vars: $d, $center (bool). "01 / Why Malaysia" → red number + label. */
if (($d['eyebrow'] ?? '') === '' && ($d['title'] ?? '') === '' && ($d['intro'] ?? '') === '') {
    return;
}
$eb = (string) ($d['eyebrow'] ?? '');
$ebHtml = eyebrow_html($eb);
?>
<div class="section-head<?= !empty($center) ? ' section-head--center' : '' ?>">
  <?php if ($eb !== ''): ?><p class="eyebrow" data-reveal><?= $ebHtml ?></p><?php endif; ?>
  <?php if (($d['title'] ?? '') !== ''): ?><h2 data-reveal style="--d:1"><?= e($d['title']) ?></h2><span class="bar" data-reveal></span><?php endif; ?>
  <?php if (($d['intro'] ?? '') !== ''): ?><p data-reveal style="--d:2"><?= nl2br(e($d['intro'])) ?></p><?php endif; ?>
</div>
