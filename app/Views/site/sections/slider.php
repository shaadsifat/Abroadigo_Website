<?php
/**
 * S1 Hero image slider (PLAN 6.2, 19.1): images only, no text over them. Height comes from slide 1's
 * ratio (no CLS), scroll-snap swipe works without JS, slider.js adds arrows/dots/autoplay.
 */
use App\Services\SliderService;

$slides = [];
foreach (SliderService::live() as $s) {
    if ($pic = SliderService::picture($s)) {
        $slides[] = ['row' => $s, 'pic' => $pic, 'href' => SliderService::link($s)];
    }
}
if (!$slides) {
    return; // empty state: section hidden, S2 moves to the top
}
$cfg = SliderService::settings();
$first = $slides[0]['pic'];
$n = count($slides);
$ratioD = $first['width'] . ' / ' . $first['height'];
$ratioM = !empty($first['mobile']) ? $first['mobile']['width'] . ' / ' . $first['mobile']['height'] : $ratioD;
?>
<section class="hs hs--<?= e($cfg['transition']) ?>" aria-roledescription="carousel" aria-label="Highlights" style="--hs-r:<?= e($ratioD) ?>;--hs-rm:<?= e($ratioM) ?>"
  <?= $n > 1 ? 'data-js="' . e(asset('js/slider.js')) . '" ' : '' ?>data-interval="<?= (int) $cfg['interval'] ?>"<?= $cfg['autoplay'] && $n > 1 ? ' data-autoplay' : '' ?>>
  <div class="hs__track" data-hs-track>
    <?php foreach ($slides as $i => $sl): $img = picture($sl['pic'], ['sizes' => '100vw', 'priority' => $i === 0, 'class' => 'hs__pic']); ?>
      <div class="hs__slide<?= $i === 0 ? ' is-active' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= $n ?>" data-hs-slide>
        <?php if ($sl['href']): [$url, $blank] = $sl['href']; ?>
          <a class="hs__link" href="<?= e($url) ?>"<?= $blank ? ' target="_blank" rel="noopener"' : '' ?> data-hs-id="<?= (int) $sl['row']['id'] ?>"<?= $i > 0 ? ' tabindex="-1"' : '' ?>><?= $img ?></a>
        <?php else: ?>
          <?= $img ?>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($n > 1): ?>
    <?php if ($cfg['arrows']): ?>
      <button class="hs__arrow hs__arrow--prev" type="button" data-hs-prev aria-label="Previous slide" hidden><?= icon('chevron-left') ?></button>
      <button class="hs__arrow hs__arrow--next" type="button" data-hs-next aria-label="Next slide" hidden><?= icon('chevron-right') ?></button>
    <?php endif; ?>
    <div class="hs__bar" data-hs-bar hidden>
      <?php if ($cfg['autoplay']): ?><button class="hs__play" type="button" data-hs-play aria-label="Pause slideshow"><?= icon('pause') ?><?= icon('play') ?></button><?php endif; ?>
      <?php if ($cfg['dots']): ?>
        <div class="hs__dots">
          <?php for ($i = 0; $i < $n; $i++): ?><button class="hs__dot" type="button" data-hs-dot="<?= $i ?>" aria-label="Go to slide <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span></span></button><?php endfor; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>
