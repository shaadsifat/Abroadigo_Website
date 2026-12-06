<?php
if ($d['title'] === '') { return; }
$btns = implode('', array_map(static fn ($b) => \App\Services\Sections::button($b['button'] ?? null, 'btn-on-dark'), $d['buttons'] ?? []));
?>
<section class="section section--tight"<?= $anchor !== '' ? ' id="' . e($anchor) . '"' : '' ?>>
  <div class="container">
    <div class="cta-band" data-reveal="zoom">
      <?= $this->partial('site/partials/flight', ['class' => 'cta-band__path', 'vb' => '0 0 1200 400', 'd' => 'M-20 360 C 220 300, 360 380, 560 260 S 900 60, 1240 40', 'dur' => 18]) ?>
      <div>
        <h2><?= e($d['title']) ?></h2>
        <?php if ($d['text'] !== ''): ?><p><?= e($d['text']) ?></p><?php endif; ?>
      </div>
      <?php if ($btns !== ''): ?><div class="btn-row"><?= $btns ?></div><?php endif; ?>
    </div>
  </div>
</section>
