<?php
/**
 * Blog post card (PLAN 6.13). Whole card is one link (title link stretched). Vars: $r (post row from Blog::posts),
 * $i (index, for reveal delay), $big (featured layout), $h ('h2'|'h3'), $eager (first visible image).
 */
use App\Services\Blog;

$big ??= false;
$h ??= 'h3';
$i ??= 0;
$title = ptx($r['title']);
$href = '/blog/' . $r['slug'];
$img = media_picture($r['cover_media_id'] ? (int) $r['cover_media_id'] : null, 'card_16x9', array_filter([
    'alt' => '', 'sizes' => $big ? '(max-width: 899px) 100vw, 640px' : '(max-width: 767px) 100vw, (max-width: 1279px) 50vw, 400px',
    'priority' => !empty($eager) ?: null,
]));
?>
<article class="post-card<?= $big ? ' post-card--big' : '' ?>" data-reveal style="--d:<?= $i % 3 ?>">
  <div class="post-card__media">
    <?php if ($img !== ''): ?><?= $img ?><?php else: ?>
      <div class="post-card__art" aria-hidden="true">
        <svg viewBox="0 0 320 180" preserveAspectRatio="none"><path d="M-10 150 C 70 120, 110 170, 170 110 S 280 40, 330 30" fill="none" stroke="rgba(255,255,255,.28)" stroke-width="1.6" stroke-dasharray="2 7" stroke-linecap="round"/></svg>
        <span class="post-card__ico"><?= icon($r['cat_icon'] ?: 'book-open') ?></span>
      </div>
    <?php endif; ?>
  </div>
  <div class="post-card__body">
    <p class="post-card__meta">
      <?php if (!empty($r['cat_name'])): ?><span class="post-card__cat"><?= e($r['cat_name']) ?></span><?php endif; ?>
      <time datetime="<?= e(date('Y-m-d', strtotime((string) $r['published_at']))) ?>"><?= e(Blog::date($r['published_at'])) ?></time>
    </p>
    <<?= $h ?> class="post-card__title"><a href="<?= e($href) ?>"><?= e($title) ?></a></<?= $h ?>>
    <?php if (($ex = ptx($r['excerpt'] ?? '')) !== ''): ?><p class="post-card__ex"><?= e($ex) ?></p><?php endif; ?>
    <p class="post-card__foot"><span><?= icon('clock', 'icon icon--xs') ?><?= (int) ($r['reading_minutes'] ?: 1) ?> min read</span><span class="post-card__go" aria-hidden="true"><?= icon('arrow-right') ?></span></p>
  </div>
</article>
