<?php
/** Home "Latest notices & posts" (PLAN 6.1): newest notices (pinned first) beside the newest blog posts. Hidden when both are empty. */
use App\Services\Blog;

$notices = !empty($d['show_notices']) ? Blog::latestNotices(4) : [];
$posts = [];
if (!empty($d['show_posts'])) {
    [$posts] = Blog::posts(['per' => $notices ? 2 : 3]);
}
if (!$notices && !$posts) {
    return;
}
?>
<?= $this->partial('site/sections/_open', ['extra' => 'latest-sec']) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <div class="latest<?= $notices && $posts ? '' : ' latest--one' ?>">
      <?php if ($notices): ?>
        <div class="latest__notices" data-reveal>
          <div class="latest__h"><h3><?= icon('megaphone', 'icon icon--sm') ?>Notices</h3><a class="link-arrow" href="/notices">All notices <?= icon('arrow-right') ?></a></div>
          <ol class="nlist nlist--compact" role="list"><?php foreach ($notices as $n): ?><?= $this->partial('site/partials/notice-row', ['n' => $n, 'h' => 'h4']) ?><?php endforeach; ?></ol>
        </div>
      <?php endif; ?>
      <?php if ($posts): ?>
        <div class="latest__posts">
          <div class="latest__h"><h3><?= icon('newspaper', 'icon icon--sm') ?>From the blog</h3><a class="link-arrow" href="/blog">All guides <?= icon('arrow-right') ?></a></div>
          <div class="grid <?= $notices ? 'grid--2' : 'grid--3' ?> post-grid"><?php foreach ($posts as $i => $r): ?><?= $this->partial('site/partials/post-card', ['r' => $r, 'i' => $i, 'h' => 'h4']) ?><?php endforeach; ?></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
