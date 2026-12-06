<?php
/**
 * Universities index (PLAN 6.7): instant client-side filters on the cards already in the page
 * (unis.js), shareable URLs, and the same filtering done on the server for ?q=… (works without JS).
 */
use App\Services\Catalog;

$all = Catalog::universities();
if (!$all) { return; }
$levels = Catalog::levelNames();
$fields = Catalog::fieldNames();
// Filter options: only levels / fields at least one published university offers.
$usedL = array_unique(array_merge([], ...array_column($all, 'levels')));
$usedF = array_unique(array_merge([], ...array_column($all, 'fields')));
$levelOpts = array_intersect_key($levels, array_flip($usedL));
$fieldOpts = array_intersect_key($fields, array_flip($usedF));
$cities = Catalog::cities();
$q = [
    'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
    'level' => array_values(array_filter(array_map('intval', (array) ($_GET['level'] ?? [])), static fn ($v) => isset($levels[$v]))),
    'field' => array_values(array_filter(array_map('intval', (array) ($_GET['field'] ?? [])), static fn ($v) => isset($fields[$v]))),
    'city' => in_array($_GET['city'] ?? '', $cities, true) ? (string) $_GET['city'] : '',
    'sort' => in_array($_GET['sort'] ?? '', ['az', 'featured'], true) ? (string) $_GET['sort'] : '',
];
$shown = Catalog::filter($q);
$shownIds = array_column($shown, 'id');
// Order: the filtered ones in their order, then the rest (hidden) — the script re-sorts on change.
$ordered = array_merge($shown, array_values(array_filter($all, static fn ($u) => !in_array($u['id'], $shownIds, true))));
$active = ($q['q'] !== '') + count($q['level']) + count($q['field']) + ($q['city'] !== '');
$json = array_map(static fn ($u) => ['s' => $u['slug'], 'n' => $u['name'], 't' => mb_strtolower($u['name'] . ' ' . $u['short_name'] . ' ' . $u['city'] . ' ' . $u['state']), 'c' => (string) $u['city'], 'l' => $u['levels'], 'f' => $u['fields'], 'ft' => (int) $u['is_featured'], 'fo' => (int) $u['featured_order'], 'o' => (int) $u['sort_order']], $all);
$compare = !empty($d['compare']);
$total = count($all);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'section--tight uf-sec']) ?>
  <div class="container" data-js="<?= e(asset('js/unis.js')) ?>" data-compare="<?= $compare ? '1' : '0' ?>">
    <script type="application/json" data-unis><?= json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

    <noscript><style>.uf__panel{position:static!important;transform:none!important;visibility:visible!important;box-shadow:none!important;max-height:none!important;border-radius:0!important;display:flex!important;flex-wrap:wrap;gap:10px}.uf__open,.uf__sheet-head{display:none!important}.uf__apply{display:inline-flex!important}.uf__drop summary{pointer-events:auto!important}</style></noscript>
    <form class="uf" method="get" action="/universities" role="search" aria-label="Filter universities" data-uf>
      <div class="uf__bar">
        <label class="uf__search">
          <?= icon('search') ?><span class="sr-only">Search universities</span>
          <input type="search" name="q" value="<?= e($q['q']) ?>" placeholder="Search by name or city" autocomplete="off" data-uf-q>
        </label>
        <button class="uf__open" type="button" data-uf-open aria-expanded="false" aria-controls="uf-panel"><?= icon('filter') ?>Filters<span class="uf__badge" data-uf-badge<?= $active ? '' : ' hidden' ?>><?= $active ?></span></button>
      </div>

      <div class="uf__panel" id="uf-panel" data-uf-panel>
        <div class="uf__sheet-head"><b>Filter universities</b><button class="uf__x" type="button" data-uf-close aria-label="Close filters"><?= icon('x') ?></button></div>
        <?php if ($levelOpts): ?><details class="uf__drop" data-uf-drop>
          <summary><?= icon('layers', 'icon icon--sm') ?>Study level<span class="uf__n" data-uf-n="level"><?= count($q['level']) ?: '' ?></span><?= icon('chevron-down', 'icon icon--sm uf__chev') ?></summary>
          <fieldset class="uf__opts"><legend class="sr-only">Study level</legend>
            <?php foreach ($levelOpts as $id => $label): ?><label class="uf__opt"><input type="checkbox" name="level[]" value="<?= (int) $id ?>"<?= in_array($id, $q['level'], true) ? ' checked' : '' ?>><span><?= e($label) ?></span></label><?php endforeach; ?>
          </fieldset>
        </details>
        <?php endif; ?>
        <?php if ($fieldOpts): ?><details class="uf__drop" data-uf-drop>
          <summary><?= icon('compass', 'icon icon--sm') ?>Field<span class="uf__n" data-uf-n="field"><?= count($q['field']) ?: '' ?></span><?= icon('chevron-down', 'icon icon--sm uf__chev') ?></summary>
          <fieldset class="uf__opts"><legend class="sr-only">Field of study</legend>
            <?php foreach ($fieldOpts as $id => $label): ?><label class="uf__opt"><input type="checkbox" name="field[]" value="<?= (int) $id ?>"<?= in_array($id, $q['field'], true) ? ' checked' : '' ?>><span><?= e($label) ?></span></label><?php endforeach; ?>
          </fieldset>
        </details><?php endif; ?>
        <?php if ($cities): ?>
          <label class="uf__sel"><span class="sr-only">City</span><?= icon('map-pin', 'icon icon--sm') ?>
            <select name="city" data-uf-city><option value="">All cities</option><?php foreach ($cities as $c): ?><option value="<?= e($c) ?>"<?= $q['city'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
          </label>
        <?php endif; ?>
        <label class="uf__sel"><span class="sr-only">Sort</span><?= icon('list-ordered', 'icon icon--sm') ?>
          <select name="sort" data-uf-sort><option value="">Recommended order</option><option value="az"<?= $q['sort'] === 'az' ? ' selected' : '' ?>>Name A–Z</option><option value="featured"<?= $q['sort'] === 'featured' ? ' selected' : '' ?>>Featured first</option></select>
        </label>
        <div class="uf__actions">
          <a class="uf__reset" href="/universities" data-uf-reset>Clear all</a>
          <button class="btn btn-primary uf__apply" type="submit" data-uf-apply>Show results</button>
        </div>
      </div>
    </form>

    <div class="uf__status">
      <p class="uf__count" aria-live="polite" data-uf-count><?= count($shown) === $total ? '<b>' . $total . '</b> universities' : 'Showing <b>' . count($shown) . '</b> of ' . $total . ' universities' ?></p>
      <ul class="uf__chips" data-uf-chips aria-label="Active filters"></ul>
    </div>

    <div class="grid grid--3 uf__grid" data-uf-grid>
      <?php foreach ($ordered as $i => $u): ?>
        <div class="uf__cell" data-uf-cell="<?= e($u['slug']) ?>"<?= in_array($u['id'], $shownIds, true) ? '' : ' hidden' ?>><?= $this->partial('site/partials/uni-card', ['u' => $u, 'i' => $i, 'compare' => $compare, 'levelNames' => $levels, 'heading' => 'h2']) ?></div>
      <?php endforeach; ?>
    </div>

    <div class="uf__empty" data-uf-empty<?= $shown ? ' hidden' : '' ?>>
      <span class="icon-circle"><?= icon('search') ?></span>
      <h2>No university matches these filters</h2>
      <p>Try fewer filters — or tell us what you are looking for and a counsellor will suggest options.</p>
      <div class="btn-row"><a class="btn btn-secondary" href="/universities" data-uf-reset>Clear filters</a><?= wa_button('Ask a counsellor', null, '', ['wa-ctx' => 'uni-filter-empty']) ?></div>
    </div>

    <?php if ($d['footnote'] !== ''): ?><p class="disclaimer"><?= icon('info', 'icon icon--sm') ?><?= e($d['footnote']) ?></p><?php endif; ?>

    <?php if ($compare): ?>
      <div class="cmp-bar" data-cmp-bar hidden>
        <div class="cmp-bar__inner">
          <span class="cmp-bar__icon"><?= icon('git-compare') ?></span>
          <ul class="cmp-bar__list" data-cmp-list aria-label="Universities to compare"></ul>
          <button class="cmp-bar__clear" type="button" data-cmp-clear>Clear</button>
          <a class="btn btn-primary btn--sm cmp-bar__go" href="/compare" data-cmp-go>Compare <span data-cmp-n>0</span></a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
