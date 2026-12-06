<?php
/** Service card (PLAN 6.10 index grid). Vars: $s (services row), $i (reveal delay), $heading (h2|h3) */
$heading ??= 'h3';
?>
<article class="card card--hover svc-card" data-reveal style="--d:<?= ($i ?? 0) % 3 ?>">
  <span class="icon-circle svc-card__icon"><?= icon($s['icon'] ?: 'briefcase') ?></span>
  <<?= $heading ?> class="card__title"><a class="card__link" href="/services/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a></<?= $heading ?>>
  <?php if (($s['summary'] ?? '') !== ''): ?><p class="svc-card__text"><?= pt($s['summary']) ?></p><?php endif; ?>
  <span class="link-arrow">Learn more <?= icon('arrow-right') ?></span>
</article>
