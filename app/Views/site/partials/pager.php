<?php
/** Server-side pagination (works without JS). Vars: $pg from Blog::pager(), $label */
if (($pg['pages'] ?? 1) <= 1) {
    return;
}
$link = $pg['link'];
$p = $pg['page'];
$n = $pg['pages'];
$show = array_unique(array_filter([1, $p - 1, $p, $p + 1, $n], static fn ($x) => $x >= 1 && $x <= $n));
sort($show);
?>
<?php $from = ($p - 1) * (int) ($pg['per'] ?? 0) + 1; $to = min((int) $pg['total'], $p * (int) ($pg['per'] ?? 0)); ?>
<nav class="pager" aria-label="<?= e($label ?? 'Pages') ?>">
  <div class="pager__bar">
    <?php if ($pg['prev']): ?><a class="pager__a pager__a--nav" href="<?= e($pg['prev']) ?>" rel="prev"><?= icon('arrow-left') ?><span>Newer</span></a><?php else: ?><span class="pager__a pager__a--nav is-off" aria-hidden="true"><?= icon('arrow-left') ?><span>Newer</span></span><?php endif; ?>
    <ol class="pager__nums">
      <?php $last = 0; foreach ($show as $k): ?>
        <?php if ($k - $last > 1): ?><li class="pager__gap" aria-hidden="true">…</li><?php endif; ?>
        <li><?php if ($k === $p): ?><span class="pager__a is-on" aria-current="page"><?= $k ?></span><?php else: ?><a class="pager__a" href="<?= e($link($k)) ?>" aria-label="Page <?= $k ?>"><?= $k ?></a><?php endif; ?></li>
      <?php $last = $k; endforeach; ?>
    </ol>
    <?php if ($pg['next']): ?><a class="pager__a pager__a--nav" href="<?= e($pg['next']) ?>" rel="next"><span>Older</span><?= icon('arrow-right') ?></a><?php else: ?><span class="pager__a pager__a--nav is-off" aria-hidden="true"><span>Older</span><?= icon('arrow-right') ?></span><?php endif; ?>
  </div>
  <?php if (!empty($pg['per'])): ?><p class="pager__info">Showing <b><?= $from ?></b> to <b><?= $to ?></b> of <b><?= (int) $pg['total'] ?></b></p><?php endif; ?>
</nav>
