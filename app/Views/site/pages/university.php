<?php
/**
 * University landing page (PLAN 6.8). Every block is edited in Admin → Universities;
 * empty blocks are hidden. Vars: $p (state.page + id), $def, $levelNames, $fieldNames
 */
use App\Services\Catalog;
use App\Services\EntityService;
use App\Services\SiteData;

$this->layout('site/layout', ['bodyClass' => 'page-uni']);
$name = (string) $p['name'];
$slug = (string) $p['slug'];
$levelIds = array_map('intval', $p['levels'] ?? []);
$fieldIds = array_map('intval', $p['fields'] ?? []);
$levels = array_values(array_intersect_key($levelNames, array_flip($levelIds)));
$fields = array_values(array_intersect_key($fieldNames, array_flip($fieldIds)));
$mono = SiteData::monogram(['short_name' => $p['short_name'] ?? '', 'name' => $name]);
$city = trim((string) ($p['city'] ?? ''));
$state = trim((string) ($p['state'] ?? ''));
$place = implode(', ', array_filter([$city, $state !== $city ? $state : '', trim((string) ($p['country'] ?? '')) ?: 'Malaysia']));
$waText = wa_msg('university', ['university' => $name]);
$crumbs = [['Home', '/'], ['Universities', '/universities'], [$name, null]];

$cover = media_picture($p['cover_media_id'] ?? null, 'uni_cover', ['alt' => '', 'priority' => true, 'sizes' => '100vw', 'img_class' => 'uni-hero__img']);
$logo = media_picture($p['logo_media_id'] ?? null, 'uni_logo', ['alt' => $name . ' logo', 'sizes' => '88px', 'priority' => true]);

$programmes = $p['programmes'] ?? [];
$reqs = array_values(array_filter($p['entry_requirements'] ?? [], static fn ($r) => has_text($r['body'] ?? '')));
$intakes = $p['intakes'] ?? [];
$facilities = $p['facilities'] ?? [];
$gallery = array_values(array_filter($p['gallery'] ?? [], static fn ($g) => !empty($g['image'])));
$faqs = $p['faqs'] ?? [];
$hasOverview = has_text($p['overview'] ?? '');
$hasCampus = has_text($p['campus_life'] ?? '') || $facilities;
$hasAccom = has_text($p['accommodation_text'] ?? '') || !empty($p['accommodation_media_id']);
$hasMap = trim((string) ($p['address'] ?? '')) !== '' || (($p['map_lat'] ?? '') !== '' && ($p['map_lng'] ?? '') !== '') || ($p['map_url'] ?? '') !== '';
$months = EntityService::MONTHS;
$intakeMonths = array_values(array_unique(array_map(static fn ($i) => $months[$i['month']] ?? '', $intakes)));

$tabs = array_filter([
    'overview' => $hasOverview ? 'Overview' : null,
    'programmes' => $programmes ? 'Programmes' : null,
    'requirements' => $reqs ? 'Entry requirements' : null,
    'intakes' => $intakes ? 'Intakes' : null,
    'campus' => $hasCampus || $hasAccom ? 'Campus life' : null,
    'gallery' => $gallery ? 'Gallery' : null,
    'location' => $hasMap ? 'Location' : null,
    'faq' => $faqs ? 'FAQ' : null,
]);

// Map facade: Google embed only after a click (PLAN 15.6).
$mapQuery = ($p['map_lat'] ?? '') !== '' && ($p['map_lng'] ?? '') !== '' ? $p['map_lat'] . ',' . $p['map_lng'] : trim($name . ', ' . ($p['address'] ?: $place));
$mapEmbed = 'https://www.google.com/maps?q=' . rawurlencode($mapQuery) . '&output=embed';
$mapOpen = ($p['map_url'] ?? '') !== '' ? $p['map_url'] : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQuery);

$related = Catalog::related(['id' => $p['id'], 'city' => $city, 'levels' => $levelIds, 'fields' => $fieldIds], 3);

$ld = array_filter([
    '@context' => 'https://schema.org', '@type' => 'CollegeOrUniversity', 'name' => $name,
    'url' => url('/universities/' . $slug),
    'sameAs' => ($p['official_url'] ?? '') !== '' ? [$p['official_url']] : null,
    'description' => pt($p['card_excerpt'] ?? '') ?: null,
    'logo' => !empty($p['logo_media_id']) ? url(media_src((int) $p['logo_media_id'], 'uni_logo', 256)) : null,
    'image' => !empty($p['cover_media_id']) ? url(media_src((int) $p['cover_media_id'], 'uni_cover', 1440)) : null,
    'foundingDate' => ($p['established_year'] ?? '') !== '' ? (string) $p['established_year'] : null,
    'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => trim((string) ($p['address'] ?? '')) ?: null, 'addressLocality' => $city ?: null, 'addressRegion' => $state ?: null, 'addressCountry' => 'MY']),
]);
?>
<section class="uni-hero<?= $cover !== '' ? ' uni-hero--cover' : '' ?>">
  <?php if ($cover !== ''): ?><div class="uni-hero__media"><?= $cover ?></div><?php else: ?>
    <?= $this->partial('site/partials/flight', ['class' => 'uni-hero__path', 'vb' => '0 0 720 300', 'd' => 'M10 270 C 170 210, 250 290, 400 170 S 620 50, 710 30', 'from' => [10, 270], 'to' => [710, 30], 'dur' => 12]) ?>
  <?php endif; ?>
  <div class="container uni-hero__inner">
    <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
    <div class="uni-hero__head">
      <span class="uni-hero__logo<?= $logo !== '' ? ' has-logo' : '' ?>"><?= $logo !== '' ? $logo : '<span aria-hidden="true">' . e($mono) . '</span>' ?></span>
      <div class="uni-hero__text">
        <h1><?= e($name) ?></h1>
        <?php if (($p['tagline'] ?? '') !== ''): ?><p class="uni-hero__tag"><?= pt($p['tagline']) ?></p><?php endif; ?>
        <p class="uni-hero__place"><?= icon('map-pin', 'icon icon--sm') ?><?= e($place) ?></p>
      </div>
    </div>
    <?php if ($levels): ?><ul class="chips uni-hero__chips" aria-label="Study levels offered"><?php foreach ($levels as $l): ?><li class="chip"><?= icon('graduation-cap') ?><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <div class="btn-row uni-hero__btns">
      <a class="btn btn-primary btn--lg" href="/contact?university=<?= e($slug) ?>" data-magnetic>Apply with Abroadigo <?= icon('arrow-right') ?></a>
      <?= wa_button('Ask on WhatsApp', $waText, 'btn--lg', ['wa-ctx' => 'university']) ?>
    </div>
  </div>
</section>

<?php if (count($tabs) > 1): ?>
<nav class="uni-tabs" aria-label="On this page" data-js="<?= e(asset('js/uni-page.js')) ?>">
  <div class="container"><ul class="uni-tabs__list">
    <?php foreach ($tabs as $id => $label): ?><li><a href="#<?= e($id) ?>" data-tab-link><?= e($label) ?></a></li><?php endforeach; ?>
  </ul></div>
</nav>
<?php else: ?><span hidden data-js="<?= e(asset('js/uni-page.js')) ?>"></span><?php endif; ?>

<div class="container uni-layout">
  <aside class="uni-aside" aria-label="Key facts">
    <div class="card uni-facts">
      <h2 class="uni-facts__title">Key facts</h2>
      <dl class="uni-facts__list">
        <div><dt><?= icon('map-pin') ?>Location</dt><dd><?= e($place) ?></dd></div>
        <?php if (($p['institution_type'] ?? '') !== ''): ?><div><dt><?= icon('building-2') ?>Type</dt><dd><?= e($p['institution_type']) ?></dd></div><?php endif; ?>
        <?php if (($p['established_year'] ?? '') !== ''): ?><div><dt><?= icon('calendar') ?>Established</dt><dd><?= e($p['established_year']) ?></dd></div><?php endif; ?>
        <?php if ($levels): ?><div><dt><?= icon('layers') ?>Levels</dt><dd><?= e(implode(', ', $levels)) ?></dd></div><?php endif; ?>
        <div><dt><?= icon('calendar-days') ?>Intakes</dt><dd><?= $intakeMonths ? e(implode(', ', $intakeMonths)) : 'Ask us for the next intake' ?></dd></div>
        <div><dt><?= icon('wallet') ?>Fees</dt><dd><?= ($p['fee_note'] ?? '') !== '' ? pt($p['fee_note']) : 'Ask us on WhatsApp for current fees' ?></dd></div>
        <?php if (($p['official_url'] ?? '') !== ''): ?><div><dt><?= icon('globe') ?>Website</dt><dd><a href="<?= e($p['official_url']) ?>" target="_blank" rel="noopener nofollow"><span><?= e(preg_replace('#^https?://(www\.)?|/$#', '', $p['official_url'])) ?></span><?= icon('arrow-up-right', 'icon icon--xs') ?></a></dd></div><?php endif; ?>
      </dl>
      <div class="uni-facts__cta">
        <p>Free guidance on <?= e($p['short_name'] ?: $name) ?> — programmes, documents and visa.</p>
        <?= wa_button('Ask a counsellor', $waText, 'btn--block', ['wa-ctx' => 'university-facts']) ?>
      </div>
    </div>
  </aside>

  <div class="uni-main">
    <?php if ($hasOverview): ?>
      <section class="uni-sec" id="overview" aria-labelledby="h-overview">
        <h2 id="h-overview">Overview</h2>
        <div class="prose"><?= rich($p['overview']) ?></div>
        <?php if ($fields): ?><div class="uni-sec__sub"><h3>Fields of study</h3><ul class="chips"><?php foreach ($fields as $f): ?><li class="chip chip--outline"><?= e($f) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($programmes): ?>
      <section class="uni-sec" id="programmes" aria-labelledby="h-prog">
        <div class="uni-sec__head">
          <h2 id="h-prog">Programmes</h2>
          <p class="uni-sec__count"><span data-prog-count><?= count($programmes) ?></span> programme<?= count($programmes) === 1 ? '' : 's' ?></p>
        </div>
        <?php
        $progLevels = array_values(array_unique(array_filter(array_map(static fn ($r) => (int) $r['level_id'], $programmes))));
        $progFields = array_values(array_unique(array_filter(array_map(static fn ($r) => (int) $r['field_id'], $programmes))));
        if (count($programmes) > 5): ?>
        <div class="prog-filter" data-prog-filter hidden>
          <label class="prog-filter__search"><?= icon('search', 'icon icon--sm') ?><span class="sr-only">Search programmes</span><input type="search" placeholder="Search programmes" data-prog-q></label>
          <?php if (count($progLevels) > 1): ?><label class="sr-only" for="prog-l">Level</label><select id="prog-l" data-prog-level><option value="">All levels</option><?php foreach ($progLevels as $lid): if (!isset($levelNames[$lid])) { continue; } ?><option value="<?= $lid ?>"><?= e($levelNames[$lid]) ?></option><?php endforeach; ?></select><?php endif; ?>
          <?php if (count($progFields) > 1): ?><label class="sr-only" for="prog-f">Field</label><select id="prog-f" data-prog-field><option value="">All fields</option><?php foreach ($progFields as $fid): if (!isset($fieldNames[$fid])) { continue; } ?><option value="<?= $fid ?>"><?= e($fieldNames[$fid]) ?></option><?php endforeach; ?></select><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="prog-table-wrap">
          <table class="prog-table">
            <thead><tr><th scope="col">Programme</th><th scope="col">Level</th><th scope="col">Field</th><th scope="col">Duration</th></tr></thead>
            <tbody>
              <?php foreach ($programmes as $r): $lid = (int) $r['level_id']; $fid = (int) $r['field_id']; ?>
                <tr data-prog data-level="<?= $lid ?>" data-field="<?= $fid ?>">
                  <th scope="row"><?= e($r['name']) ?><?php if (($r['note'] ?? '') !== ''): ?><small><?= pt($r['note']) ?></small><?php endif; ?></th>
                  <td data-label="Level"><?= e($levelNames[$lid] ?? '—') ?></td>
                  <td data-label="Field"><?= e($fieldNames[$fid] ?? '—') ?></td>
                  <td data-label="Duration"><?= e($r['duration'] !== '' ? $r['duration'] : '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <p class="prog-empty" data-prog-empty hidden><?= icon('search', 'icon icon--sm') ?>No programme matches. <button type="button" class="link" data-prog-reset>Show all</button></p>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($reqs): ?>
      <section class="uni-sec" id="requirements" aria-labelledby="h-req">
        <h2 id="h-req">Entry requirements</h2>
        <div class="accordion">
          <?php foreach ($reqs as $i => $r): $lbl = $r['level'] === 'general' ? 'All levels' : ($levelNames[(int) $r['level']] ?? 'Requirements'); ?>
            <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($lbl) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body prose"><?= rich($r['body']) ?></div></details>
          <?php endforeach; ?>
        </div>
        <p class="uni-note"><?= icon('info', 'icon icon--sm') ?>Requirements change by intake. Send us your results on WhatsApp and we will check them for you.</p>
      </section>
    <?php endif; ?>

    <?php if ($intakes): ?>
      <section class="uni-sec" id="intakes" aria-labelledby="h-int">
        <h2 id="h-int">Intakes &amp; deadlines</h2>
        <ul class="intakes" role="list">
          <?php foreach ($intakes as $it): ?>
            <li class="intake"><span class="intake__cal" aria-hidden="true"><?= e(mb_substr($months[$it['month']] ?? '', 0, 3)) ?></span><div><b><?= e($months[$it['month']] ?? '') ?></b><?php if (($it['note'] ?? '') !== ''): ?><small><?= pt($it['note']) ?></small><?php endif; ?></div></li>
          <?php endforeach; ?>
        </ul>
        <p class="uni-note"><?= icon('info', 'icon icon--sm') ?>Dates and deadlines change every year — confirm with us before you apply.</p>
      </section>
    <?php endif; ?>

    <?php if ($hasCampus || $hasAccom): ?>
      <section class="uni-sec" id="campus" aria-labelledby="h-campus">
        <h2 id="h-campus">Campus life &amp; facilities</h2>
        <?php if (has_text($p['campus_life'] ?? '')): ?><div class="prose"><?= rich($p['campus_life']) ?></div><?php endif; ?>
        <?php if ($facilities): ?>
          <ul class="facilities" role="list">
            <?php foreach ($facilities as $f): ?><li><span class="icon-circle"><?= icon($f['icon'] ?: 'circle-check') ?></span><?= e($f['label']) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if ($hasAccom): $aimg = media_picture($p['accommodation_media_id'] ?? null, 'gallery_4x3', ['alt' => '', 'sizes' => '(max-width: 767px) 100vw, 360px']); ?>
          <div class="accom<?= $aimg !== '' ? ' accom--media' : '' ?>">
            <?php if ($aimg !== ''): ?><div class="accom__media media-frame"><?= $aimg ?></div><?php endif; ?>
            <div><h3><?= icon('house', 'icon icon--sm') ?>Accommodation near campus</h3><?php if (has_text($p['accommodation_text'] ?? '')): ?><div class="prose"><?= rich($p['accommodation_text']) ?></div><?php endif; ?></div>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($gallery): ?>
      <section class="uni-sec" id="gallery" aria-labelledby="h-gal">
        <h2 id="h-gal">Gallery</h2>
        <ul class="gallery" role="list" data-gallery>
          <?php foreach ($gallery as $i => $g):
              $big = media_src((int) $g['image'], 'gallery_4x3', 1600);
              $pic = \App\Services\ImageService::picture((int) $g['image'], 'gallery_4x3'); ?>
            <li><a class="gallery__item" href="<?= e($big) ?>" data-gl="<?= $i ?>" aria-label="Open photo <?= $i + 1 ?> of <?= count($gallery) ?>"><?= media_picture((int) $g['image'], 'gallery_4x3', ['alt' => (string) ($pic['alt'] ?? ''), 'sizes' => '(max-width: 767px) 50vw, 240px']) ?><span class="gallery__zoom" aria-hidden="true"><?= icon('search') ?></span></a></li>
          <?php endforeach; ?>
        </ul>
        <dialog class="lightbox" data-lightbox aria-label="Photo viewer">
          <button class="lightbox__close" type="button" data-lb-close aria-label="Close"><?= icon('x') ?></button>
          <button class="lightbox__nav lightbox__nav--prev" type="button" data-lb-prev aria-label="Previous photo"><?= icon('chevron-left') ?></button>
          <figure class="lightbox__fig"><img alt="" data-lb-img><figcaption data-lb-cap></figcaption></figure>
          <button class="lightbox__nav lightbox__nav--next" type="button" data-lb-next aria-label="Next photo"><?= icon('chevron-right') ?></button>
        </dialog>
      </section>
    <?php endif; ?>

    <?php if ($hasMap): ?>
      <section class="uni-sec" id="location" aria-labelledby="h-loc">
        <h2 id="h-loc">Location</h2>
        <?php if (trim((string) $p['address']) !== ''): ?><p class="uni-address"><?= icon('map-pin', 'icon icon--sm') ?><?= nl2br(pt($p['address'])) ?></p><?php endif; ?>
        <div class="map-facade" data-map="<?= e($mapEmbed) ?>" data-map-title="Map of <?= e($name) ?>">
          <svg class="map-facade__art" viewBox="0 0 640 260" aria-hidden="true" preserveAspectRatio="xMidYMid slice"><rect width="640" height="260" fill="#EEF3F9"/><path d="M0 180 C 120 150, 180 220, 300 170 S 520 80, 640 110" fill="none" stroke="#D5DEEA" stroke-width="14"/><path d="M90 0 L 150 260 M 420 0 L 380 260 M 0 70 L 640 40" stroke="#fff" stroke-width="10"/><path d="M60 230 C 200 120, 320 210, 470 110" fill="none" stroke="#1A5FA8" stroke-width="2" stroke-dasharray="3 8" stroke-linecap="round"/><circle cx="470" cy="110" r="7" fill="#DC0D1D"/><circle cx="470" cy="110" r="16" fill="none" stroke="#DC0D1D" stroke-opacity=".3" stroke-width="2"/></svg>
          <div class="map-facade__ui">
            <button class="btn btn-secondary" type="button" data-map-load><?= icon('map') ?>Show map</button>
            <a class="link-arrow" href="<?= e($mapOpen) ?>" target="_blank" rel="noopener">Open in Google Maps <?= icon('arrow-up-right') ?></a>
          </div>
          <p class="map-facade__note">The map loads from Google only when you tap “Show map”.</p>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($faqs): ?>
      <section class="uni-sec" id="faq" aria-labelledby="h-faq">
        <h2 id="h-faq">Questions about <?= e($p['short_name'] ?: $name) ?></h2>
        <div class="accordion">
          <?php foreach ($faqs as $i => $f): ?>
            <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($f['q']) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= nl2br(pt($f['a'])) ?></div></details>
          <?php endforeach; ?>
        </div>
        <script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => pt($f['a'])]], $faqs)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
      </section>
    <?php endif; ?>

    <?php if (!$tabs): ?>
      <section class="uni-sec uni-soon">
        <span class="icon-circle"><?= icon('message-circle') ?></span>
        <div><h2>Details coming soon</h2><p>We are adding programmes, entry requirements and intakes for <?= e($name) ?>. Ask a counsellor on WhatsApp for the latest information today.</p></div>
      </section>
    <?php endif; ?>

    <p class="disclaimer"><?= icon('info', 'icon icon--sm') ?>Information is a summary for guidance only. Please confirm current programmes, fees and requirements with the university or our counsellors.</p>
  </div>
</div>

<?php if ($related): ?>
<section class="section section--soft uni-related" aria-labelledby="h-rel">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Keep exploring</p><h2 id="h-rel">Similar universities</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="grid grid--3 snap-row">
      <?php foreach ($related as $i => $r): ?><?= $this->partial('site/partials/uni-card', ['u' => $r, 'i' => $i, 'levelNames' => $levelNames]) ?><?php endforeach; ?>
    </div>
    <div class="sec-foot sec-foot--center"><a class="btn btn-secondary" href="/universities">See all universities <?= icon('arrow-right') ?></a></div>
  </div>
</section>
<?php endif; ?>

<script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
