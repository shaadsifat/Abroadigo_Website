<?php
/** /notices (PLAN 6.12): type tabs, search, pinned first, 15 per page (?page=N with rel links), Archived tab. */
use App\Services\Blog;

$per = max(5, min(50, (int) ($d['per_page'] ?? 15)));
$page = max(1, (int) ($_GET['page'] ?? 1));
$type = isset(Blog::NOTICE_TYPES[$_GET['type'] ?? '']) ? (string) $_GET['type'] : '';
$archived = !empty($_GET['archived']);
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
[$rows, $total] = Blog::notices(['type' => $type, 'q' => $q, 'archived' => $archived, 'page' => $page, 'per' => $per]);
$pg = Blog::pager('/notices', $page, $total, $per, ['type' => $type, 'archived' => $archived ? 1 : '', 'q' => $q]);
Blog::$rel = array_filter(['prev' => $pg['prev'] ? url($pg['prev']) : null, 'next' => $pg['next'] ? url($pg['next']) : null]);
$nArch = Blog::archivedCount();
$tab = static fn (array $o) => '/notices' . (($qs = http_build_query(array_filter($o + ['q' => $q]))) ? '?' . $qs : '');
?>
<?= $this->partial('site/sections/_open', ['extra' => 'notices-sec section--tight']) ?>
  <div class="container container--mid">
    <div class="blog-bar">
      <nav class="chips-nav" aria-label="Notice types">
        <a class="chip-link<?= !$type && !$archived ? ' is-on' : '' ?>" href="<?= e($tab([])) ?>"<?= !$type && !$archived ? ' aria-current="page"' : '' ?>>All</a>
        <?php foreach (Blog::NOTICE_TYPES as $tv => $tl): ?><a class="chip-link<?= $type === $tv && !$archived ? ' is-on' : '' ?>" href="<?= e($tab(['type' => $tv])) ?>"<?= $type === $tv && !$archived ? ' aria-current="page"' : '' ?>><?= e($tl) ?></a><?php endforeach; ?>
        <?php if ($nArch): ?><a class="chip-link chip-link--muted<?= $archived ? ' is-on' : '' ?>" href="<?= e($tab(['archived' => 1])) ?>"<?= $archived ? ' aria-current="page"' : '' ?>><?= icon('archive', 'icon icon--xs') ?>Archived</a><?php endif; ?>
      </nav>
      <form class="blog-search" role="search" method="get" action="/notices">
        <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
        <?php if ($archived): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
        <label class="sr-only" for="notice-q">Search notices</label>
        <?= icon('search') ?><input id="notice-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search notices…" maxlength="80">
      </form>
    </div>
    <?php if ($q !== ''): ?><p class="blog-found" role="status"><?= $total ?> result<?= $total === 1 ? '' : 's' ?> for “<?= e($q) ?>” · <a href="<?= e('/notices' . ($type ? '?type=' . $type : '')) ?>">Clear search</a></p><?php endif; ?>

    <?php if ($rows): ?>
      <ol class="nlist" role="list">
        <?php foreach ($rows as $n): ?><?= $this->partial('site/partials/notice-row', ['n' => $n]) ?><?php endforeach; ?>
      </ol>
      <?= $this->partial('site/partials/pager', ['pg' => $pg, 'label' => 'Notice pages']) ?>
    <?php else: ?>
      <div class="blog-empty"><span class="icon-circle"><?= icon('megaphone') ?></span><h2>No notices<?= $type ? ' of this type' : '' ?> right now</h2><p>Follow us here for intake openings, deadlines and events — or ask on WhatsApp.</p></div>
    <?php endif; ?>
    <p class="nfeed"><a href="/notices/feed.xml"><?= icon('rss', 'icon icon--xs') ?>RSS feed</a></p>
  </div>
</section>
