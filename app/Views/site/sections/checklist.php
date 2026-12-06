<?php
$items = array_values(array_filter($d['items'], static fn ($i) => ($i['text'] ?? '') !== ''));
if (!$items) { return; }
$btns = implode('', array_map(static fn ($b) => \App\Services\Sections::button($b['button'] ?? null), $d['buttons'] ?? []));
$side = $d['side_title'] !== '' || $d['side_text'] !== '';
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <div class="checklist card<?= $side ? ' checklist--side' : '' ?>" data-reveal>
      <div class="checklist__main">
        <?php if ($d['eyebrow'] !== ''): ?><p class="eyebrow"><?= eyebrow_html($d['eyebrow']) ?></p><?php endif; ?>
        <?php if ($d['title'] !== ''): ?><h2><?= e($d['title']) ?></h2><?php endif; ?>
        <ul class="ticks">
          <?php foreach ($items as $it): ?><li><span class="ticks__icon"><?= icon('check') ?></span><?= e($it['text']) ?></li><?php endforeach; ?>
        </ul>
        <?php if ($btns !== ''): ?><div class="btn-row"><?= $btns ?></div><?php endif; ?>
      </div>
      <?php if ($side): ?>
        <aside class="checklist__side">
          <span class="icon-circle icon-circle--red"><?= icon('graduation-cap') ?></span>
          <?php if ($d['side_title'] !== ''): ?><h3><?= e($d['side_title']) ?></h3><?php endif; ?>
          <?php if ($d['side_text'] !== ''): ?><p><?= nl2br(e($d['side_text'])) ?></p><?php endif; ?>
        </aside>
      <?php endif; ?>
    </div>
  </div>
</section>
