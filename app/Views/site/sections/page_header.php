<?php
/** Page hero: breadcrumb, H1, lead, buttons, optional image. Context: crumbs */
$img = media_picture($d['image'] ?? null, 'page_hero', ['priority' => true, 'sizes' => '(max-width: 899px) 100vw, 520px']);
$btns = implode('', array_map(static fn ($b) => \App\Services\Sections::button($b['button'] ?? null), $d['buttons'] ?? []));
?>
<section class="page-hero<?= $img ? ' page-hero--media' : '' ?>"<?= $anchor !== '' ? ' id="' . e($anchor) . '"' : '' ?>>
  <?= $this->partial('site/partials/flight', ['class' => 'page-hero__path', 'vb' => '0 0 720 300', 'd' => 'M20 260 C 180 200, 260 280, 400 170 S 620 40, 700 30', 'from' => [20, 260], 'to' => [700, 30], 'dur' => 12]) ?>
  <div class="container page-hero__grid">
    <div>
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $context['crumbs'] ?? []]) ?>
      <?php if ($d['eyebrow'] !== ''): ?><p class="eyebrow"><?= e($d['eyebrow']) ?></p><?php endif; ?>
      <h1><?= e($d['title'] !== '' ? $d['title'] : ($context['title'] ?? '')) ?></h1>
      <?php if ($d['lead'] !== ''): ?><p class="lead"><?= e($d['lead']) ?></p><?php endif; ?>
      <?php if ($btns !== ''): ?><div class="btn-row page-hero__btns"><?= $btns ?></div><?php endif; ?>
    </div>
    <?php if ($img): ?><div class="page-hero__media media-frame"><?= $img ?></div><?php endif; ?>
  </div>
</section>
