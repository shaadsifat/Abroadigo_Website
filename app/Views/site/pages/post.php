<?php
/**
 * Blog post (PLAN 6.13): breadcrumb, category, H1, author + dates + reading time, 16:9 cover,
 * table of contents (sticky on desktop, collapsible on phones), article (max 720px) with the
 * WhatsApp box after the 2nd H2, tags, share, author box, FAQ, previous / next, related posts.
 * Vars: $p (post row + editor state)
 */
use App\Core\Response;
use App\Services\Blog;

$this->layout('site/layout', ['bodyClass' => 'page-post']);
$title = ptx($p['title']);
$url = url('/blog/' . $p['slug']);
$cta = '<aside class="art-cta" aria-label="Ask a counsellor"><span class="art-cta__ic">' . brand_icon('whatsapp') . '</span><div><p class="art-cta__t">Have questions?</p><p>A counsellor can answer them for your situation - free, on WhatsApp.</p></div>'
    . wa_button('Chat on WhatsApp', 'Hi Abroadigo, I read “' . $title . '” and I have a question.', 'btn--sm', ['wa-ctx' => 'post-inline']) . '</aside>';
[$body, $toc] = Blog::article((string) $p['body'], $cta);
$minutes = Blog::readingMinutes((string) $p['body']);
$tags = Blog::tags((int) $p['id']);
$faqs = array_values(array_filter($p['faqs'] ?? [], static fn ($f) => trim($f['q']) !== '' && trim($f['a']) !== ''));
$related = Blog::related($p);
[$prev, $next] = Blog::neighbours($p);
$updated = strtotime((string) $p['updated_at']) > strtotime((string) $p['published_at']) + 86400 ? $p['updated_at'] : null;
$cover = media_picture($p['cover_media_id'] ? (int) $p['cover_media_id'] : null, 'card_16x9', ['alt' => '', 'priority' => true, 'sizes' => '(max-width: 1023px) 100vw, 1040px']);
$crumbs = array_values(array_filter([['Home', '/'], ['Blog', '/blog'], $p['cat_name'] ? [$p['cat_name'], '/blog/category/' . $p['cat_slug']] : null, [$title, null]]));
$tocItems = array_values(array_filter($toc, static fn ($t) => $t['level'] === 2 || count($toc) <= 12));
?>
<article class="post" itemscope>
  <header class="post-hero">
    <div class="container container--post">
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
      <?php if ($p['cat_name']): ?><a class="post-hero__cat" href="/blog/category/<?= e($p['cat_slug']) ?>"><?= icon($p['cat_icon'] ?: 'tag', 'icon icon--xs') ?><?= e($p['cat_name']) ?></a><?php endif; ?>
      <h1 class="post-hero__title"><?= e($title) ?></h1>
      <?php if (($ex = ptx($p['excerpt'] ?? '')) !== ''): ?><p class="post-hero__lead"><?= e($ex) ?></p><?php endif; ?>
      <div class="post-hero__meta">
        <?php if ($p['author_name']): ?>
          <a class="post-by" href="/blog/author/<?= e($p['author_slug']) ?>">
            <span class="post-by__pic"><?php if ($p['author_photo'] && ($ap = media_src((int) $p['author_photo'], 'author_1x1', 64))): ?><img src="<?= e($ap) ?>" alt="" width="40" height="40"><?php else: ?><?= e(mb_substr($p['author_name'], 0, 1)) ?><?php endif; ?></span>
            <span><b><?= e($p['author_name']) ?></b><?php if ($p['author_role']): ?><small><?= e($p['author_role']) ?></small><?php endif; ?></span>
          </a>
        <?php endif; ?>
        <ul class="post-hero__facts" role="list">
          <li><?= icon('calendar', 'icon icon--xs') ?><time datetime="<?= e(date('c', strtotime((string) $p['published_at']))) ?>"><?= e(Blog::date($p['published_at'])) ?></time></li>
          <?php if ($updated): ?><li><?= icon('refresh-cw', 'icon icon--xs') ?>Updated <time datetime="<?= e(date('c', strtotime($updated))) ?>"><?= e(Blog::date($updated)) ?></time></li><?php endif; ?>
          <li><?= icon('clock', 'icon icon--xs') ?><?= $minutes ?> min read</li>
        </ul>
      </div>
    </div>
  </header>

  <?php if ($cover !== ''): ?>
    <figure class="container container--post post-cover"><?= $cover ?><?php if (($cap = ptx($p['cover_caption'] ?? '')) !== ''): ?><figcaption><?= e($cap) ?></figcaption><?php endif; ?></figure>
  <?php endif; ?>

  <div class="container container--post post-layout<?= count($tocItems) >= 2 ? ' has-toc' : '' ?>" data-js="<?= e(asset('js/article.js')) ?>">
    <?php if (count($tocItems) >= 2): ?>
      <aside class="toc">
        <details class="toc__box" open data-toc>
          <summary><?= icon('list', 'icon icon--sm') ?>On this page<span class="toc__chev"><?= icon('chevron-down', 'icon icon--sm') ?></span></summary>
          <ol class="toc__list">
            <?php foreach ($tocItems as $t): ?><li class="toc__i toc__i--<?= $t['level'] ?>"><a href="#<?= e($t['id']) ?>"><?= e($t['text']) ?></a></li><?php endforeach; ?>
          </ol>
        </details>
      </aside>
    <?php endif; ?>

    <div class="post-main">
      <div class="prose prose--article"><?= $body ?></div>

      <?php if ($tags): ?>
        <p class="post-tags"><span class="sr-only">Tags:</span><?php foreach ($tags as $t): ?><a class="post-tag" href="/blog/tag/<?= e($t['slug']) ?>">#<?= e($t['name']) ?></a><?php endforeach; ?></p>
      <?php endif; ?>
      <?= $this->partial('site/partials/share', ['url' => $url, 'title' => $title]) ?>

      <?php if ($faqs): ?>
        <section class="post-faq" aria-labelledby="h-faq">
          <h2 id="h-faq">Questions about this topic</h2>
          <div class="accordion">
            <?php foreach ($faqs as $i => $f): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e(ptx($f['q'])) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= nl2br(e(ptx($f['a']))) ?></div></details><?php endforeach; ?>
          </div>
          <script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($f) => ['@type' => 'Question', 'name' => ptx($f['q']), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => ptx($f['a'])]], $faqs)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
        </section>
      <?php endif; ?>

      <?php if ($p['author_name'] && ($bio = ptx($p['author_bio'] ?? '')) !== ''): ?>
        <aside class="author-box" aria-label="About the author">
          <span class="post-by__pic post-by__pic--lg"><?php if ($p['author_photo'] && ($ap = media_src((int) $p['author_photo'], 'author_1x1', 128))): ?><img src="<?= e($ap) ?>" alt="" width="64" height="64" loading="lazy"><?php else: ?><?= e(mb_substr($p['author_name'], 0, 1)) ?><?php endif; ?></span>
          <div><p class="author-box__k">Written by</p><p class="author-box__n"><a href="/blog/author/<?= e($p['author_slug']) ?>"><?= e($p['author_name']) ?></a><?= $p['author_role'] ? ' · <span>' . e($p['author_role']) . '</span>' : '' ?></p><p class="author-box__bio"><?= e($bio) ?></p></div>
        </aside>
      <?php endif; ?>

      <?php if ($prev || $next): ?>
        <nav class="prevnext" aria-label="More posts">
          <?php if ($prev): ?><a class="prevnext__a" href="/blog/<?= e($prev['slug']) ?>" rel="prev"><small><?= icon('arrow-left', 'icon icon--xs') ?>Previous</small><span><?= e(ptx($prev['title'])) ?></span></a><?php else: ?><span></span><?php endif; ?>
          <?php if ($next): ?><a class="prevnext__a prevnext__a--next" href="/blog/<?= e($next['slug']) ?>" rel="next"><small>Next<?= icon('arrow-right', 'icon icon--xs') ?></small><span><?= e(ptx($next['title'])) ?></span></a><?php endif; ?>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</article>

<?php if ($related): ?>
<section class="section section--soft" aria-labelledby="h-rel">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Keep reading</p><h2 id="h-rel">Related guides</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="grid grid--3">
      <?php foreach ($related as $i => $r): ?><?= $this->partial('site/partials/post-card', ['r' => $r, 'i' => $i]) ?><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $title,
    'description' => ptx($p['excerpt'] ?? '') ?: null, 'mainEntityOfPage' => $url, 'url' => $url,
    'datePublished' => date('c', strtotime((string) $p['published_at'])), 'dateModified' => date('c', strtotime((string) ($p['updated_at'] ?? $p['published_at']))),
    'image' => og_image_url($p['cover_media_id'] ? (int) $p['cover_media_id'] : null), 'wordCount' => Blog::words((string) $p['body']),
    'articleSection' => $p['cat_name'] ?: null, 'keywords' => $tags ? implode(', ', array_column($tags, 'name')) : null,
    'author' => $p['author_name'] ? ['@type' => 'Person', 'name' => $p['author_name'], 'url' => url('/blog/author/' . $p['author_slug'])] : ['@type' => 'Organization', 'name' => (string) setting('general.site_name', 'Abroadigo Education')],
    'publisher' => ['@type' => 'Organization', 'name' => (string) setting('general.site_name', 'Abroadigo Education'), 'url' => url('/')],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
