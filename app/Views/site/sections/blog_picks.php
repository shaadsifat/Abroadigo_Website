<?php
/** Blog: three hand-picked posts (admin chooses each; empty picks fall back to the newest posts). */
use App\Services\Blog;
use App\Services\Sections;

$posts = Blog::picks([$d['post_1'] ?? '', $d['post_2'] ?? '', $d['post_3'] ?? ''], 3);
if (!$posts) { return; }
$btn = Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'bp-sec']) ?>
  <div class="container">
    <div class="bp__top">
      <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
      <?php if ($btn !== ''): ?><div class="bp__btn"><?= $btn ?></div><?php endif; ?>
    </div>
    <div class="grid grid--3 post-grid"><?php foreach ($posts as $i => $r): ?><?= $this->partial('site/partials/post-card', ['r' => $r, 'i' => $i, 'h' => 'h3']) ?><?php endforeach; ?></div>
  </div>
</section>
