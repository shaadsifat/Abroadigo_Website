<?php if ($d['body'] === '' && $d['title'] === '') { return; } ?>
<?= $this->partial('site/sections/_open', ['extra' => 'section--tight']) ?>
  <div class="container<?= $d['width'] === 'narrow' ? ' container--narrow' : '' ?>">
    <div class="prose<?= $d['width'] === 'wide' ? ' prose--wide' : '' ?>">
      <?php if ($d['title'] !== ''): ?><h2><?= e($d['title']) ?></h2><?php endif; ?>
      <?= $d['body'] /* sanitised on save (HtmlSanitizer) */ ?>
    </div>
  </div>
</section>
