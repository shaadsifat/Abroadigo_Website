<?php
/** Blog sidebar (PLAN 19.8): other categories, latest notices, WhatsApp CTA. Vars: $current (category id or 0) */
use App\Services\Blog;

$cats = array_filter(Blog::categories(), static fn ($c) => (int) $c['n'] > 0);
$notices = Blog::latestNotices(3);
?>
<aside class="blog-side">
  <?php if ($cats): ?>
  <div class="blog-side__box">
    <h2 class="blog-side__h">Categories</h2>
    <ul class="blog-side__cats" role="list">
      <?php foreach ($cats as $c): ?>
        <li><a href="/blog/category/<?= e($c['slug']) ?>"<?= (int) $c['id'] === (int) ($current ?? 0) ? ' aria-current="page"' : '' ?>><span class="blog-side__ci"><?= icon($c['icon'] ?: 'tag') ?></span><?= e($c['name']) ?><span class="blog-side__n"><?= (int) $c['n'] ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
  <?php if ($notices): ?>
  <div class="blog-side__box">
    <h2 class="blog-side__h">Latest notices</h2>
    <ul class="blog-side__notes" role="list">
      <?php foreach ($notices as $n): ?>
        <li><a href="/notices/<?= e($n['slug']) ?>"><time datetime="<?= e(date('Y-m-d', strtotime($n['published_at']))) ?>"><?= e(Blog::date($n['published_at'], 'j M')) ?></time><span><?= e(ptx($n['title'])) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
    <a class="link-arrow" href="/notices">All notices <?= icon('arrow-right') ?></a>
  </div>
  <?php endif; ?>
  <div class="blog-side__box blog-side__cta">
    <span class="icon-circle"><?= icon('message-circle') ?></span>
    <h2 class="blog-side__h">Have a question?</h2>
    <p>Ask a counsellor about universities, documents or the Student Pass - free, on WhatsApp.</p>
    <?= wa_button('Chat on WhatsApp', wa_msg(), 'btn--block', ['wa-ctx' => 'blog-side']) ?>
  </div>
</aside>
