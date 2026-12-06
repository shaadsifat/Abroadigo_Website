<?php
$img = media_picture($d['image'] ?? null, 'section_side_4x5', ['sizes' => '(max-width: 899px) 100vw, 520px']);
$btn = \App\Services\Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container split<?= $d['image_side'] === 'left' ? ' split--flip' : '' ?><?= $img ? '' : ' split--solo' ?>">
    <div class="split__text">
      <?php if ($d['eyebrow'] !== ''): ?><p class="eyebrow" data-reveal><?= eyebrow_html($d['eyebrow']) ?></p><?php endif; ?>
      <?php if ($d['title'] !== ''): ?><h2 data-reveal style="--d:1"><?= e($d['title']) ?></h2><span class="bar" data-reveal></span><?php endif; ?>
      <div class="prose" data-reveal style="--d:2"><?= $d['body'] ?></div>
      <?php if ($btn !== ''): ?><div class="btn-row" style="margin-top:28px"><?= $btn ?></div><?php endif; ?>
    </div>
    <?php if ($img): ?><div class="split__media media-frame" data-reveal="zoom"><?= $img ?></div><?php endif; ?>
  </div>
</section>
