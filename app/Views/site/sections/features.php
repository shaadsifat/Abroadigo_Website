<?php
$items = array_values(array_filter($d['items'], static fn ($i) => ($i['title'] ?? '') !== ''));
if (!$items) { return; }
$btn = \App\Services\Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <div class="grid grid--<?= (int) $d['columns'] ?>">
      <?php foreach ($items as $i => $it): ?>
        <article class="card card--hover card-feature" data-reveal style="--d:<?= $i % 4 ?>">
          <span class="icon-circle"><?= icon($it['icon'] !== '' ? $it['icon'] : 'check') ?></span>
          <h3><?= e($it['title']) ?></h3>
          <?php if ($it['text'] !== ''): ?><p><?= e($it['text']) ?></p><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if ($d['closing'] !== '' || $btn !== ''): ?>
      <div class="sec-foot" data-reveal>
        <?php if ($d['closing'] !== ''): ?><p class="sec-foot__line"><?= e($d['closing']) ?></p><?php endif; ?>
        <?= $btn ?>
      </div>
    <?php endif; ?>
  </div>
</section>
