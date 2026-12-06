<?php
/** S10 Link cards (Extra support → service pages). The whole card is clickable. */
use App\Services\Sections;

$items = array_values(array_filter($d['items'] ?? [], static fn ($i) => ($i['title'] ?? '') !== ''));
if (!$items) { return; }
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <div class="grid grid--4">
      <?php foreach ($items as $i => $it): $h = Sections::href($it['link'] ?? null); ?>
        <article class="card card--hover card-feature card-link" data-reveal style="--d:<?= $i % 4 ?>">
          <span class="icon-circle icon-circle--red"><?= icon($it['icon'] !== '' ? $it['icon'] : 'check') ?></span>
          <h3><?php if ($h): ?><a class="card__link" href="<?= e($h[0]) ?>"<?= $h[1] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($it['title']) ?></a><?php else: ?><?= e($it['title']) ?><?php endif; ?></h3>
          <?php if ($it['text'] !== ''): ?><p><?= e($it['text']) ?></p><?php endif; ?>
          <?php if ($h): ?><span class="link-arrow">Learn more <?= icon('arrow-right') ?></span><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
