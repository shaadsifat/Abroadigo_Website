<?php
/** S2 Welcome intro (holds the page H1) + student photo collage (PLAN 6.2 S2). */
use App\Services\Sections;

$btns = implode('', array_map(static fn ($b) => Sections::button($b['button'] ?? null), $d['buttons'] ?? []));
$points = array_values(array_filter($d['points'] ?? [], static fn ($p) => ($p['text'] ?? '') !== ''));
$eb = (string) ($d['eyebrow'] ?? '');
$main = media_picture(isset($d['image']) ? (int) $d['image'] : null, 'intro_main', ['class' => 'ic__img']);
$small = media_picture(isset($d['image_small']) ? (int) $d['image_small'] : null, 'intro_small', ['class' => 'ic__img']);
$bTop = trim((string) ($d['badge_top'] ?? ''));
$bBot = trim((string) ($d['badge_bottom'] ?? ''));
?>
<?= $this->partial('site/sections/_open', ['extra' => 'home-intro']) ?>
  <?= $this->partial('site/partials/flight', ['class' => 'home-intro__path', 'vb' => '0 0 1200 520', 'd' => 'M-20 470 C 220 380, 330 520, 560 330 S 900 90, 1220 60', 'from' => [-20, 470], 'to' => [1220, 60], 'dur' => 16]) ?>
  <div class="container home-intro__grid<?= $main === '' ? ' home-intro__grid--solo' : '' ?>">
    <div class="home-intro__copy">
      <?php if ($eb !== ''): ?><p class="eyebrow home-intro__eyebrow"><?= icon('graduation-cap', 'icon icon--sm') ?><?= e($eb) ?></p><?php endif; ?>
      <h1 class="home-intro__title"><?= e($d['title']) ?></h1>
      <?php if (($d['lead'] ?? '') !== ''): ?><p class="home-intro__lead"><?= e($d['lead']) ?></p><?php endif; ?>
      <?php if ($btns !== ''): ?><div class="btn-row home-intro__btns"><?= $btns ?></div><?php endif; ?>
      <?php if ($points): ?>
        <ul class="trust trust--grid">
          <?php foreach ($points as $i => $p): ?><li data-reveal style="--d:<?= $i ?>"><span class="trust__icon"><?= icon('check') ?></span><?= e($p['text']) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <?php if ($main !== ''): ?>
      <div class="ic<?= $small !== '' ? ' ic--duo' : '' ?>" aria-hidden="false">
        <span class="ic__back" aria-hidden="true"></span>
        <span class="ic__dots" aria-hidden="true"></span>
        <svg class="ic__ring" viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="56" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 7" stroke-linecap="round"/></svg>
        <figure class="ic__main" data-reveal="zoom"><?= $main ?></figure>
        <?php if ($small !== ''): ?><figure class="ic__small" data-reveal="up" style="--d:2"><?= $small ?></figure><?php endif; ?>
        <?php if ($bTop !== ''): ?><p class="ic__badge ic__badge--top" data-reveal style="--d:3"><span class="ic__bi"><?= icon('graduation-cap') ?></span><?= e($bTop) ?></p><?php endif; ?>
        <?php if ($bBot !== ''): ?><p class="ic__badge ic__badge--bottom" data-reveal style="--d:4"><span class="ic__bi ic__bi--red"><?= icon('plane-takeoff') ?></span><?= e($bBot) ?></p><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
