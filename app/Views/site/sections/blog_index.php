<?php
/**
 * /blog (PLAN 6.13): category chips (real links), search, featured post, grid 3/2/1, server-side
 * pagination (20 per page by default); "Load more" enhances it with skeleton cards (blog.js).
 */
use App\Services\Blog;

$per = max(3, min(50, (int) ($d['per_page'] ?? 20)));
$page = max(1, (int) ($_GET['page'] ?? 1));
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
$cats = array_filter(Blog::categories(), static fn ($c) => (int) $c['n'] > 0);
$featured = !empty($d['show_featured']) && $q === '' ? Blog::featured(((int) ($d['featured_post'] ?? 0)) ?: null) : null;
$exclude = $featured ? [(int) $featured['id']] : [];
[$rows, $total] = Blog::posts(['page' => $page, 'per' => $per, 'q' => $q, 'exclude' => $exclude]);
$pg = Blog::pager('/blog', $page, $total, $per, ['q' => $q]);
Blog::$rel = array_filter(['prev' => $pg['prev'] ? url($pg['prev']) : null, 'next' => $pg['next'] ? url($pg['next']) : null]);
$showFeatured = $featured && $page === 1;
?>
<?= $this->partial('site/sections/_open', ['extra' => 'blog-sec section--tight']) ?>
  <div class="container">
    <div class="blog-bar">
      <nav class="chips-nav" aria-label="Blog categories">
        <a class="chip-link is-on" href="/blog" aria-current="page">All</a>
        <?php foreach ($cats as $c): ?><a class="chip-link" href="/blog/category/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
      </nav>
      <form class="blog-search" role="search" method="get" action="/blog">
        <label class="sr-only" for="blog-q">Search the blog</label>
        <?= icon('search') ?><input id="blog-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search guides…" maxlength="80">
      </form>
    </div>

    <?php if ($q !== ''): ?>
      <p class="blog-found" role="status"><?= $total ?> result<?= $total === 1 ? '' : 's' ?> for “<?= e($q) ?>” · <a href="/blog">Clear search</a></p>
    <?php endif; ?>

    <?php if ($showFeatured): ?><?= $this->partial('site/partials/post-card', ['r' => $featured, 'big' => true, 'h' => 'h2', 'eager' => true]) ?><?php endif; ?>

    <?php if ($rows): ?>
      <div class="grid grid--3 post-grid" data-js="<?= e(asset('js/blog.js')) ?>" data-more-url="/api/blog-cards" data-q="<?= e($q) ?>" data-exclude="<?= e(implode(',', $exclude)) ?>" data-page="<?= $page ?>">
        <?php foreach ($rows as $i => $r): ?><?= $this->partial('site/partials/post-card', ['r' => $r, 'i' => $i, 'h' => 'h2']) ?><?php endforeach; ?>
      </div>
      <?php if ($pg['next']): ?>
        <div class="loadmore" hidden data-loadmore>
          <button class="btn btn-secondary" type="button" data-loadmore-btn>Load more guides <?= icon('chevron-down') ?></button>
        </div>
      <?php endif; ?>
      <div data-pager><?= $this->partial('site/partials/pager', ['pg' => $pg, 'label' => 'Blog pages']) ?></div>
      <template data-skeleton><article class="post-card is-skel" aria-hidden="true"><div class="post-card__media"><span class="skel"></span></div><div class="post-card__body"><span class="skel skel--line skel--s"></span><span class="skel skel--line"></span><span class="skel skel--line skel--m"></span><span class="skel skel--line skel--l"></span></div></article></template>
    <?php elseif (!$showFeatured): ?>
      <div class="blog-empty"><span class="icon-circle"><?= icon('search') ?></span><h2><?= $q !== '' ? 'Nothing found' : 'No posts yet' ?></h2><p><?= $q !== '' ? 'Try a shorter word, or ask us directly on WhatsApp.' : 'New guides are on the way. Meanwhile, ask us anything on WhatsApp.' ?></p><?= wa_button('Ask on WhatsApp', wa_msg(), 'btn--sm', ['wa-ctx' => 'blog-empty']) ?></div>
    <?php endif; ?>
  </div>
</section>
