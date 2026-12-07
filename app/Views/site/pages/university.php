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

// Featured photo (top right): the Card photo, else the Cover photo.
$feat = !empty($p['card_media_id'])
    ? media_picture((int) $p['card_media_id'], 'uni_card', ['alt' => '', 'priority' => true, 'class' => 'ic__img', 'sizes' => '(max-width: 899px) 92vw, 560px'])
    : media_picture($p['cover_media_id'] ?? null, 'uni_cover', ['alt' => '', 'priority' => true, 'class' => 'ic__img', 'sizes' => '(max-width: 899px) 92vw, 560px']);
$logo = media_picture($p['logo_media_id'] ?? null, 'uni_logo', ['alt' => $name . ' logo', 'sizes' => '88px', 'priority' => true]);

$reqs = array_values(array_filter($p['entry_requirements'] ?? [], static fn ($r) => has_text($r['body'] ?? '')));
$intakes = $p['intakes'] ?? [];
$gallery = array_values(array_filter($p['gallery'] ?? [], static fn ($g) => !empty($g['image'])));
$faqs = $p['faqs'] ?? [];
$hasOverview = has_text($p['overview'] ?? '');
$lines = static fn ($v) => array_values(array_filter(array_map(static fn ($l) => trim(html_entity_decode(pt($l), ENT_QUOTES)), explode("\n", (string) $v)), static fn ($l) => $l !== ''));
$highlights = $lines($p['highlights'] ?? '');
$hasCampus = has_text($p['campus_life'] ?? '');
$hasAccom = has_text($p['accommodation_text'] ?? '') || !empty($p['accommodation_media_id']);
$hasMap = trim((string) ($p['address'] ?? '')) !== '' || (($p['map_lat'] ?? '') !== '' && ($p['map_lng'] ?? '') !== '') || ($p['map_url'] ?? '') !== '';
$months = EntityService::MONTHS;
$intakeMonths = array_values(array_unique(array_map(static fn ($i) => $months[$i['month']] ?? '', $intakes)));

// "At a glance" card: short facts in two columns, lists as pills, fees as a note underneath.
$facts = [
    ['building-2', 'Type', ($p['institution_type'] ?? '') ?: 'Ask us'],
    ['calendar', 'Established', ($p['established_year'] ?? '') ?: 'Ask us'],
    ['map-pin', 'Location', $place],
    ['calendar-days', 'Intakes', $intakeMonths ? implode(', ', $intakeMonths) : (trim(html_entity_decode(pt($p['intake_note'] ?? ''), ENT_QUOTES)) ?: 'Ask us for the next intake')],
];
$factLists = array_filter([
    ['layers', 'Study levels', $levels],
    ['compass', 'Fields of study', $fields],
], static fn ($f) => $f[2]);
$feeText = ($p['fee_note'] ?? '') !== '' ? trim(html_entity_decode(pt($p['fee_note']), ENT_QUOTES)) : 'Fees change by programme and intake. Ask us on WhatsApp for the current fees.';
$tabs = array_filter([
    'overview' => $hasOverview ? 'Overview' : null,
    'glance' => 'At a glance',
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
    'description' => pt($p['card_excerpt'] ?? '') ?: null,
    'logo' => !empty($p['logo_media_id']) ? url(media_src((int) $p['logo_media_id'], 'uni_logo', 256)) : null,
    'image' => !empty($p['cover_media_id']) ? url(media_src((int) $p['cover_media_id'], 'uni_cover', 1440)) : null,
    'foundingDate' => ($p['established_year'] ?? '') !== '' ? (string) $p['established_year'] : null,
    'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => trim((string) ($p['address'] ?? '')) ?: null, 'addressLocality' => $city ?: null, 'addressRegion' => $state ?: null, 'addressCountry' => 'MY']),
]);
?>
<section class="page-hero page-hero--media field-hero uni-hero2">
  <?= $this->partial('site/partials/flight', ['class' => 'page-hero__path', 'vb' => '0 0 720 300', 'd' => 'M20 260 C 180 200, 260 280, 400 170 S 620 40, 700 30', 'from' => [20, 260], 'to' => [700, 30], 'dur' => 12]) ?>
  <div class="container page-hero__grid">
    <div>
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
      <p class="eyebrow"><?= e(($p['institution_type'] ?? '') ?: 'University') ?><?= ($p['established_year'] ?? '') !== '' ? ' · Since ' . e($p['established_year']) : '' ?></p>
      <h1><?= e($name) ?></h1>
      <?php if (($p['tagline'] ?? '') !== ''): ?><p class="lead"><?= pt($p['tagline']) ?></p><?php endif; ?>
      <p class="uni-hero2__place"><?= icon('map-pin', 'icon icon--sm') ?><?= e($place) ?></p>
      <div class="btn-row page-hero__btns">
        <a class="btn btn-primary btn--lg" href="/contact?university=<?= e($slug) ?>#form">Apply with Abroadigo <?= icon('arrow-right', 'icon btn__arrow') ?></a>
        <?= wa_button('Ask on WhatsApp', $waText, 'btn--lg', ['wa-ctx' => 'university']) ?>
      </div>
    </div>
    <div class="field-hero__media uh-media">
      <?php if ($feat !== ''): ?>
        <div class="ic fh-ic uh-ic">
          <span class="ic__back" aria-hidden="true"></span>
          <span class="ic__dots" aria-hidden="true"></span>
          <figure class="ic__main" data-reveal="zoom"><?= $feat ?></figure>
          <span class="uh-logo"><?= $logo !== '' ? $logo : '<span aria-hidden="true">' . e($mono) . '</span>' ?></span>
          <?php if ($levels): ?><p class="ic__badge ic__badge--bottom" data-reveal style="--d:3"><span class="ic__bi ic__bi--red"><?= icon('graduation-cap') ?></span><?= count($levels) ?> study level<?= count($levels) === 1 ? '' : 's' ?></p><?php endif; ?>
        </div>
      <?php else: ?>
        <span class="uni-hero__logo has-logo uh-logo--solo"><?= $logo !== '' ? $logo : '<span aria-hidden="true">' . e($mono) . '</span>' ?></span>
      <?php endif; ?>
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
  <aside class="uni-aside" aria-label="Plan your application">
    <div class="card uni-facts">
      <h2 class="uni-facts__title">Plan your application</h2>
      <ul class="uh-steps" role="list">
        <li><?= icon('message-circle', 'icon icon--sm') ?>Share your results on WhatsApp</li>
        <li><?= icon('graduation-cap', 'icon icon--sm') ?>We check programmes and entry requirements</li>
        <li><?= icon('file-check', 'icon icon--sm') ?>We guide your application and Student Pass</li>
      </ul>
      <div class="uni-facts__cta">
        <p>Free guidance on <?= e($p['short_name'] ?: $name) ?>. Fees and intake dates change, so ask us for the latest.</p>
        <?= wa_button('Ask a counsellor', $waText, 'btn--block', ['wa-ctx' => 'university-facts']) ?>
        <a class="link-arrow uh-compare" href="/compare?u=<?= e($slug) ?>">Compare with other universities <?= icon('arrow-right') ?></a>
      </div>
    </div>
  </aside>

  <div class="uni-main">
    <?php if ($hasOverview): ?>
      <section class="uni-sec" id="overview" aria-labelledby="h-overview">
        <h2 id="h-overview">Overview</h2>
        <div class="prose uh-prose"><?= rich($p['overview']) ?></div>
      </section>
      <section class="uni-sec" id="glance" aria-labelledby="h-glance">
        <h2 id="h-glance">At a glance</h2>
        <div class="ug">
          <dl class="ug__grid">
            <?php foreach ($facts as [$ic, $lbl, $val]): ?>
              <div class="ug__item"><span class="ug__ic"><?= icon($ic) ?></span><div><dt><?= e($lbl) ?></dt><dd><?= e($val) ?></dd></div></div>
            <?php endforeach; ?>
          </dl>
          <?php foreach ($factLists as [$ic, $lbl, $list]): ?>
            <div class="ug__row"><span class="ug__ic"><?= icon($ic) ?></span><div><p class="ug__lbl"><?= e($lbl) ?></p><ul class="ug__pills" role="list"><?php foreach ($list as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div></div>
          <?php endforeach; ?>
          <div class="ug__fee"><span class="ug__ic ug__ic--red"><?= icon('wallet') ?></span><p><b>Fees</b><?= e($feeText) ?></p></div>
        </div>
        <?php if ($highlights): ?>
          <h3 class="uh-sub">Highlights</h3>
          <ul class="fd-skills" role="list"><?php foreach ($highlights as $h): ?><li><span class="fd-skills__ic"><?= icon('check', 'icon icon--sm') ?></span><?= e($h) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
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
        <h2 id="h-campus">Campus life</h2>
        <?php if (has_text($p['campus_life'] ?? '')): ?><div class="prose"><?= rich($p['campus_life']) ?></div><?php endif; ?>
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
        <div><h2>Details coming soon</h2><p>We are adding entry requirements and intakes for <?= e($name) ?>. Ask a counsellor on WhatsApp for the latest information today.</p></div>
      </section>
    <?php endif; ?>

    <p class="disclaimer"><?= icon('info', 'icon icon--sm') ?>Information is a summary for guidance only. Please confirm current courses, fees and requirements with the university or our counsellors.</p>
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
