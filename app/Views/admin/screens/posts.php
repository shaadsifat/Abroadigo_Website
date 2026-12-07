<?php
$featuredId = (int) (\App\Services\Blog::featured(((int) (json_decode((string) \App\Core\DB::value("SELECT data FROM page_sections WHERE section_type = 'blog_index' ORDER BY id LIMIT 1"), true)['featured_post'] ?? 0)) ?: null)['id'] ?? 0);
/** Blog posts list (PLAN 10.8). Vars: $rows, $def, $status, $cat, $q, $counts, $cats */
$this->layout('admin/layout', [
    'title' => 'Blog',
    'description' => 'Guides and articles. Each post gets a table of contents, reading time, related posts and its own SEO panel.',
    'active' => 'blog',
    'crumbs' => [['Blog', null]],
]);
$base = admin_url('blog/posts');
$pills = [
    'published' => ['pill--green', 'circle-check', 'Published'],
    'scheduled' => ['pill--blue', 'clock', 'Scheduled'],
    'draft' => ['pill--grey', 'pencil', 'Draft'],
];
$link = static fn (array $over) => $base . (($qs = http_build_query(array_filter(array_replace(['status' => $status, 'category' => $cat ?: '', 'q' => $q], $over), static fn ($v) => $v !== '' && $v !== 0))) ? '?' . $qs : '');
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="/blog" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">View blog</span></a>
  <button class="btn btn--primary" type="button" data-dialog-open="post-new"><?= icon('plus') ?>New post</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>Write guides that answer real questions students ask on WhatsApp. One clear topic per post.</p>
  <h3>Structure</h3>
  <p>Use <b>H2</b> for main sections and <b>H3</b> inside them. The table of contents, reading time and the WhatsApp box after the 2nd section are added for you.</p>
  <h3>Scheduling</h3>
  <p>Choose <b>Scheduled</b> and a future date: the post goes live by itself at that time.</p>
  <h3>Facts</h3>
  <p>Never invent fees, visa success rates or rankings. Link to the official source instead.</p>
<?php $this->stop(); ?>

<?= $this->partial('admin/partials/blog-tabs', ['on' => 'post']) ?>

<section class="card card--flush">
  <div class="toolbar">
    <nav class="segtabs" aria-label="Filter by status">
      <?php foreach (['' => ['All', $counts['all_n']], 'published' => ['Published', $counts['published']], 'scheduled' => ['Scheduled', $counts['scheduled']], 'draft' => ['Drafts', $counts['draft']]] as $sv => [$sl, $sn]): ?>
        <a class="segtabs__a<?= $status === $sv ? ' is-on' : '' ?>" href="<?= e($link(['status' => $sv])) ?>"<?= $status === $sv ? ' aria-current="true"' : '' ?>><?= e($sl) ?> <span><?= (int) $sn ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form class="toolbar__form" method="get" action="<?= e($base) ?>">
      <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <div class="select toolbar__select">
        <label class="sr-only" for="post-cat">Category</label>
        <select class="input" id="post-cat" name="category" data-autosubmit>
          <option value="">All categories</option>
          <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $cat === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select><?= icon('chevrons-up-down', 'icon select__icon') ?>
      </div>
      <label class="toolbar__search">
        <?= icon('search') ?><span class="sr-only">Search posts</span>
        <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search posts…" autocomplete="off">
      </label>
    </form>
  </div>

  <?php if (!$rows): ?>
    <div class="empty">
      <div class="empty__art"><span class="empty__icon"><?= icon('newspaper') ?></span></div>
      <h2 class="empty__title"><?= $q !== '' || $cat || $status !== '' ? 'No posts match' : 'No posts yet' ?></h2>
      <p class="empty__text"><?= $q !== '' || $cat || $status !== '' ? 'Try another filter or search.' : 'Write your first guide — students search for answers before they message you.' ?></p>
      <?php if ($q === '' && !$cat && $status === ''): ?><button class="btn btn--primary" type="button" data-dialog-open="post-new"><?= icon('plus') ?>New post</button><?php endif; ?>
    </div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table table--posts">
      <thead><tr><th scope="col">Post</th><th scope="col" class="hide-sm">Category</th><th scope="col" class="hide-sm">Author</th><th scope="col">Status</th><th scope="col" class="hide-sm">Date</th><th scope="col" class="hide-sm num">Words</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): [$pc, $pi, $pl] = $pills[$r['state']]; $edit = $base . '/' . $r['id']; ?>
          <tr>
            <td data-label="Post">
              <a class="post-row" href="<?= e($edit) ?>">
                <span class="post-row__thumb"><?php if ($r['cover_media_id'] && ($src = media_src((int) $r['cover_media_id'], 'card_16x9', 200))): ?><img src="<?= e($src) ?>" alt="" loading="lazy"><?php else: ?><?= icon('newspaper') ?><?php endif; ?></span>
                <span class="post-row__text"><b><?= e($r['title']) ?><?php if ((int) $r['id'] === $featuredId): ?> <span class="post-row__star" title="Featured at the top of the blog"><?= icon('star', 'icon icon--xs') ?></span><?php endif; ?></b><small class="mono">/blog/<?= e($r['slug']) ?></small></span>
              </a>
            </td>
            <td data-label="Category" class="hide-sm"><?= $r['cat_name'] ? e($r['cat_name']) : '<span class="muted">None</span>' ?></td>
            <td data-label="Author" class="hide-sm"><?= $r['author_name'] ? e($r['author_name']) : '<span class="muted">None</span>' ?></td>
            <td data-label="Status"><span class="pill <?= $pc ?>"><?= icon($pi) ?><?= $pl ?></span></td>
            <td data-label="Date" class="hide-sm"><?php if ($r['published_at']): ?><time datetime="<?= e(date('c', strtotime($r['published_at']))) ?>"><?= e(date('j M Y', strtotime($r['published_at']))) ?></time><?php if ($r['state'] === 'scheduled'): ?><small class="muted d-block"><?= e(date('H:i', strtotime($r['published_at']))) ?></small><?php endif; ?><?php else: ?><span class="muted">—</span><?php endif; ?></td>
            <td data-label="Words" class="hide-sm num"><span class="<?= $r['words'] < 300 ? 'muted' : '' ?>"><?= number_format($r['words']) ?></span><small class="muted d-block"><?= (int) max(1, ceil($r['words'] / 200)) ?> min read</small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<dialog class="mdm mdm--sm" id="post-new" aria-labelledby="post-new-title">
  <form method="post" action="<?= e($base . '/new') ?>">
    <?= csrf_field() ?>
    <div class="mdm__head">
      <div><h2 id="post-new-title">New post</h2><p class="mdm__sub">It starts as a draft. Write it, then publish or schedule.</p></div>
      <button class="adm-iconbtn" type="button" data-dialog-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="mdm__pad form-grid">
      <?= $this->partial('admin/partials/field', ['field' => ['type' => 'text', 'label' => 'Title'], 'name' => 'name', 'value' => '', 'rule' => (require base_path('app/config/field_rules.php'))['post_title'], 'error' => null]) ?>
    </div>
    <div class="mdm__foot">
      <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
      <button class="btn btn--primary" type="submit"><?= icon('plus') ?>Create draft</button>
    </div>
  </form>
</dialog>

<?php $this->start('scripts'); ?>
<script src="<?= e(asset('admin/js/entities-admin.js')) ?>"></script>
<?php $this->stop(); ?>
