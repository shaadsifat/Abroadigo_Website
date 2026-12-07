<?php
/**
 * Category / tag / author listing (PLAN 19.8): H1 + intro, optional banner, featured post, grid (9 per page),
 * sidebar (categories, latest notices, WhatsApp), bottom text (collapsed on phones), FAQ.
 * Vars: $kind, $item, $h1, $name, $intro, $bottom, $banner, $faqs, $featured, $rows, $total, $page, $base, $pg
 */
use App\Core\Response;

$this->layout('site/layout', ['bodyClass' => 'page-blog-list']);
$banner ??= null;
$featured ??= null;
$intro ??= '';
$bottom ??= '';
$faqs ??= [];
$crumbs = [['Home', '/'], ['Blog', '/blog'], [$name, null]];
$eyebrow = ['category' => 'Category', 'tag' => 'Tag', 'author' => 'Author'][$kind];
$bannerPic = $banner ? media_picture((int) $banner, 'category_banner', ['alt' => '', 'sizes' => '(max-width: 1279px) 100vw, 1200px']) : '';
?>
<section class="page-hero page-hero--blog">
  <div class="container">
    <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
    <?php if ($kind === 'author'): ?>
      <div class="author-head">
        <span class="post-by__pic post-by__pic--xl"><?php if ($item['photo_media_id'] && ($ap = media_src((int) $item['photo_media_id'], 'author_1x1', 128))): ?><img src="<?= e($ap) ?>" alt="" width="96" height="96"><?php else: ?><?= e(mb_substr($item['name'], 0, 1)) ?><?php endif; ?></span>
        <div><p class="eyebrow"><?= e($item['role_title'] ?: 'Author') ?></p><h1><?= e($h1) ?></h1><?php if (($bio = ptx($item['bio'] ?? '')) !== ''): ?><p class="lead"><?= e($bio) ?></p><?php endif; ?></div>
      </div>
    <?php else: ?>
      <p class="eyebrow"><?= e($eyebrow) ?></p>
      <h1><?= e($h1) ?></h1>
      <?php if (has_text($intro)): ?><div class="lead prose prose--lead"><?= $intro ?></div><?php elseif (($d = ptx($item['description'] ?? '')) !== ''): ?><p class="lead"><?= e($d) ?></p><?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <?php if ($bannerPic !== ''): ?><div class="blog-banner"><?= $bannerPic ?></div><?php endif; ?>
    <div class="blog-wrap">
      <div class="blog-wrap__main">
        <?php if ($featured): ?><?= $this->partial('site/partials/post-card', ['r' => $featured, 'big' => true, 'h' => 'h2', 'eager' => true]) ?><?php endif; ?>
        <?php if ($rows): ?>
          <div class="grid grid--2 post-grid">
            <?php foreach ($rows as $i => $r): ?><?= $this->partial('site/partials/post-card', ['r' => $r, 'i' => $i, 'h' => 'h2']) ?><?php endforeach; ?>
          </div>
        <?php elseif (!$featured): ?>
          <div class="blog-empty"><span class="icon-circle"><?= icon('newspaper') ?></span><h2>No posts here yet</h2><p>New guides are on the way. Meanwhile, ask us anything on WhatsApp.</p><a class="btn btn-secondary" href="/blog">All posts <?= icon('arrow-right') ?></a></div>
        <?php endif; ?>
        <?= $this->partial('site/partials/pager', ['pg' => $pg, 'label' => $name . ' pages']) ?>
      </div>
      <?= $this->partial('site/partials/blog-side', ['current' => $kind === 'category' ? (int) $item['id'] : 0]) ?>
    </div>
  </div>
</section>

<?php if (has_text($bottom) && $page === 1): ?>
<section class="section section--tight section--soft">
  <div class="container container--narrow">
    <details class="readmore" open data-js="<?= e(asset('js/article.js')) ?>"><summary><span>About <?= e($name) ?></span><span class="readmore__more">Read more<?= icon('chevron-down', 'icon icon--sm') ?></span></summary><div class="prose"><?= $bottom ?></div></details>
  </div>
</section>
<?php endif; ?>

<?php if ($faqs): ?>
<section class="section" aria-labelledby="h-faq">
  <div class="container faq-sec">
    <div class="section-head"><p class="eyebrow">Questions</p><h2 id="h-faq"><?= e($name) ?> - common questions</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="accordion">
      <?php foreach ($faqs as $i => $f): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e(ptx($f['q'])) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= nl2br(e(ptx($f['a']))) ?></div></details><?php endforeach; ?>
    </div>
    <script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($f) => ['@type' => 'Question', 'name' => ptx($f['q']), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => ptx($f['a'])]], $faqs)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </div>
</section>
<?php endif; ?>
<?php if ($kind === 'author'): ?>
<script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(array_filter(['@context' => 'https://schema.org', '@type' => 'ProfilePage', 'mainEntity' => array_filter(['@type' => 'Person', 'name' => $item['name'], 'jobTitle' => $item['role_title'] ?: null, 'description' => ptx($item['bio'] ?? '') ?: null, 'worksFor' => ['@type' => 'Organization', 'name' => (string) setting('general.site_name', 'Abroadigo Education')]])]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
