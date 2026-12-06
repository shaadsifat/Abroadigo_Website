<?php
$items = array_values(array_filter($d['items'], static fn ($i) => ($i['value'] ?? '') !== ''));
if (!$items) { return; }
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d, 'center' => true]) ?>
    <div class="grid grid--<?= min(4, count($items)) ?> stats-row">
      <?php foreach ($items as $i => $it): ?>
        <div class="stat" data-reveal style="--d:<?= $i ?>"><div class="stat__num"><?= e($it['value']) ?></div><div class="stat__label"><?= e($it['label']) ?></div></div>
      <?php endforeach; ?>
    </div>
    <?php if ($d['footnote'] !== ''): ?><p class="footnote"><?= e($d['footnote']) ?></p><?php endif; ?>
  </div>
</section>
