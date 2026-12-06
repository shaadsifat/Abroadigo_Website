<?php
$items = array_values(array_filter($d['items'], static fn ($i) => ($i['label'] ?? '') !== '' && ($i['value'] ?? '') !== ''));
if (!$items) { return; }
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <dl class="facts card" data-reveal>
      <?php foreach ($items as $it): ?><div class="facts__row"><dt><?= e($it['label']) ?></dt><dd><?= e($it['value']) ?></dd></div><?php endforeach; ?>
    </dl>
    <?php if ($d['footnote'] !== ''): ?><p class="footnote"><?= e($d['footnote']) ?></p><?php endif; ?>
  </div>
</section>
