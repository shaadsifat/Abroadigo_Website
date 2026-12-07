<?php
/**
 * Study level page (PLAN 6.5): hero, who it's for, typical entry requirements, typical duration,
 * universities offering this level, other fields, FAQ, WhatsApp CTA. Vars: $p, $def, $levelNames, $fieldNames
 */
use App\Services\Catalog;

$this->layout('site/layout', ['bodyClass' => 'page-level']);
$name = (string) $p['name'];
$crumbs = [['Home', '/'], ['Study Levels', '/study-levels'], [$name, null]];
$wa = wa_msg('level', ['level' => $name]);
$unis = Catalog::forLevel((int) $p['id']);
$faqs = $p['faqs'] ?? [];
$waBtn = ['label' => 'Ask about ' . $name, 'style' => 'whatsapp', 'link' => ['type' => 'wa', 'page' => null, 'path' => '', 'url' => '', 'text' => $wa, 'new_tab' => true]];
$hero = ['eyebrow' => 'Study level', 'title' => $name, 'lead' => html_entity_decode(pt($p['short_text'] ?? ''), ENT_QUOTES), 'image' => $p['image_media_id'] ?? null,
    'buttons' => [['button' => $waBtn], ['button' => ['label' => 'Browse universities', 'style' => 'secondary', 'link' => ['type' => 'path', 'page' => null, 'path' => '/universities?level[]=' . (int) $p['id'], 'url' => '', 'text' => '', 'new_tab' => false]]]]];
$duration = trim(html_entity_decode(pt($p['typical_duration'] ?? ''), ENT_QUOTES));
$who = trim(html_entity_decode(pt($p['who_for'] ?? ''), ENT_QUOTES));
$others = array_values(array_filter(Catalog::levels(), static fn ($l) => (int) $l['id'] !== (int) $p['id']));
$photo = media_picture(!empty($p['card_media_id']) ? (int) $p['card_media_id'] : null, 'level_card', ['class' => 'ic__img', 'priority' => true, 'sizes' => '(max-width: 899px) 92vw, 560px']);
$lead = trim(html_entity_decode(pt(($p['card_desc'] ?? '') ?: ($p['short_text'] ?? '')), ENT_QUOTES));
$short = preg_replace('/\s+(Programme|Degree)$/i', '', $name);
$uniUrl = $unis ? '/universities?level[]=' . (int) $p['id'] : '/universities';
$points = array_values(array_filter($p['help_points'] ?? [], static fn ($r) => trim((string) ($r['title'] ?? '')) !== ''));
$outcomes = array_values(array_filter($p['outcomes'] ?? [], static fn ($r) => trim((string) ($r['title'] ?? '')) !== ''));
$subjects = array_values(array_filter(array_map(static fn ($l) => trim(html_entity_decode(pt($l), ENT_QUOTES)), preg_split('/\R/', (string) ($p['subjects'] ?? '')) ?: [])));
$allUnis = Catalog::universities();
$logoUnis = $unis ?: $allUnis;
?>
<?php if ($photo === ''): ?>
<?= $this->partial('site/sections/page_header', ['d' => $hero, 'bg' => 'white', 'anchor' => '', 'context' => ['crumbs' => $crumbs, 'title' => $name]]) ?>
<?php else: ?>
<section class="section home-intro lvp-hero">
  <?= $this->partial('site/partials/flight', ['class' => 'home-intro__path', 'vb' => '0 0 1200 520', 'd' => 'M-20 470 C 220 380, 330 520, 560 330 S 900 90, 1220 60', 'from' => [-20, 470], 'to' => [1220, 60], 'dur' => 16]) ?>
  <div class="container home-intro__grid">
    <div class="home-intro__copy">
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
      <p class="eyebrow home-intro__eyebrow"><?= icon($p['icon'] ?: 'graduation-cap', 'icon icon--sm') ?>Study level</p>
      <h1 class="home-intro__title"><?= e($name) ?></h1>
      <p class="home-intro__lead"><?= e($lead) ?></p>
      <div class="btn-row home-intro__btns"><?= \App\Services\Sections::button($waBtn) ?><a class="btn btn-secondary" href="<?= e($uniUrl) ?>">Browse universities<?= icon('arrow-right', 'icon btn__arrow') ?></a></div>
    </div>
    <div class="ic">
      <span class="ic__back" aria-hidden="true"></span>
      <span class="ic__dots" aria-hidden="true"></span>
      <figure class="ic__main" data-reveal="zoom"><?= $photo ?></figure>
      <p class="ic__badge ic__badge--bottom" data-reveal style="--d:3"><span class="ic__bi ic__bi--red"><?= icon('message-circle') ?></span>Free counselling</p>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($points): ?>
<section class="section section--soft lvp-help" aria-labelledby="h-help">
  <div class="container">
    <div class="section-head section-head--center"><p class="eyebrow">How we help</p><h2 id="h-help">Your <?= e($short) ?> journey, made simple</h2><span class="bar" aria-hidden="true"></span>
      <p>From choosing a subject to settling in Malaysia, a counsellor guides every step.</p></div>
    <ul class="lvp-points" role="list">
      <?php foreach ($points as $i => $pt): ?>
        <li class="lvp-point" data-reveal style="--d:<?= $i % 4 ?>">
          <span class="lvp-point__ic"><?= icon(($pt['icon'] ?? '') ?: 'check') ?></span>
          <h3><?= e($pt['title']) ?></h3>
          <?php if (($pt['text'] ?? '') !== ''): ?><p><?= e($pt['text']) ?></p><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="section section--tight">
  <div class="container topic">
    <div class="topic__main">
      <?php if ($who !== ''): ?>
        <div class="topic-who" data-reveal>
          <span class="icon-circle icon-circle--red"><?= icon('users') ?></span>
          <div><h2>Who it’s for</h2><p><?= e($who) ?></p></div>
        </div>
      <?php endif; ?>
      <?php if (has_text($p['body'] ?? '')): ?><div class="prose topic__body" data-reveal><h2>About <?= e($name) ?> study</h2><?= rich($p['body']) ?></div><?php endif; ?>
      <?php if (has_text($p['entry_requirements'] ?? '')): ?>
        <div class="prose topic__body" data-reveal>
          <h2>Typical entry requirements</h2>
          <?= rich($p['entry_requirements']) ?>
          <p class="uni-note"><?= icon('info', 'icon icon--sm') ?>Requirements vary by university and programme. Send us your results and we will check them for you.</p>
        </div>
      <?php endif; ?>
    </div>
    <aside class="topic__side">
      <div class="card uni-facts">
        <h2 class="uni-facts__title">At a glance</h2>
        <dl class="uni-facts__list">
          <?php if ($duration !== ''): ?><div><dt><?= icon('clock') ?>Typical duration</dt><dd><?= e($duration) ?> <small>— varies by university</small></dd></div><?php endif; ?>
          <div><dt><?= icon('building-2') ?>Universities</dt><dd><?= count($unis) ? count($unis) . ' on this site offer it' : 'Ask us which universities offer it' ?></dd></div>
          <div><dt><?= icon('wallet') ?>Fees</dt><dd>Ask us on WhatsApp for current fees</dd></div>
        </dl>
        <div class="uni-facts__cta"><p>Not sure this is the right level? A counsellor will look at your results with you.</p><?= wa_button('Ask a counsellor', $wa, 'btn--block', ['wa-ctx' => 'level']) ?></div>
      </div>
    </aside>
  </div>
</section>

<?php if ($outcomes || $subjects): ?>
<section class="section section--soft lvp-out" aria-labelledby="h-out">
  <div class="container">
    <?php if ($outcomes): ?>
      <div class="section-head"><p class="eyebrow">What you can achieve</p><h2 id="h-out">Where a <?= e($short) ?> can take you</h2><span class="bar" aria-hidden="true"></span></div>
      <ul class="lvp-outs" role="list">
        <?php foreach ($outcomes as $i => $o): ?>
          <li class="lvp-out__card" data-reveal style="--d:<?= $i ?>"><span class="lvp-out__n"><?= sprintf('%02d', $i + 1) ?></span><span class="lvp-out__ic"><?= icon(($o['icon'] ?? '') ?: 'sparkles') ?></span><h3><?= e($o['title']) ?></h3><?php if (($o['text'] ?? '') !== ''): ?><p><?= e($o['text']) ?></p><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($subjects): ?>
      <div class="lvp-subjects" data-reveal>
        <h3>Popular <?= e(strtolower($short)) ?> subjects in Malaysia</h3>
        <ul class="chips" role="list"><?php foreach ($subjects as $sj): ?><li class="chip chip--outline"><?= e($sj) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($allUnis): ?>
<section class="section lvp-unis" aria-labelledby="h-lvp-unis">
  <div class="container">
    <div class="lvp-unis__box" data-reveal>
      <div class="lvp-unis__text">
        <p class="eyebrow">Find your university</p>
        <h2 id="h-lvp-unis"><?= count($logoUnis) ?> universities in Malaysia, one shortlist made for you.</h2>
        <p>Compare locations, study levels and fields, then let a counsellor help you choose. It takes a minute to start.</p>
        <div class="btn-row"><a class="btn btn-primary" href="<?= e($uniUrl) ?>" data-magnetic>Explore universities<?= icon('arrow-right', 'icon btn__arrow') ?></a><?= wa_button('Ask which fits me', $wa, '', ['wa-ctx' => 'level']) ?></div>
      </div>
      <ul class="lvp-logos" role="list" aria-label="Universities on this site">
        <?php foreach (array_slice($logoUnis, 0, 12) as $u): $lg = !empty($u['logo_media_id']) ? media_picture((int) $u['logo_media_id'], 'uni_logo', ['alt' => $u['name'], 'sizes' => '120px', 'loading' => 'lazy']) : ''; ?>
          <li><a href="/universities/<?= e($u['slug']) ?>" title="<?= e($u['name']) ?>"><?= $lg !== '' ? $lg : '<span class="monogram">' . e(\App\Services\SiteData::monogram($u)) . '</span>' ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($unis): ?>
<section class="section section--soft" aria-labelledby="h-unis">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Where to study</p><h2 id="h-unis">Universities offering <?= e($name) ?> programmes</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="grid grid--3">
      <?php foreach ($unis as $i => $u): ?><?= $this->partial('site/partials/uni-card', ['u' => $u, 'i' => $i, 'levelNames' => $levelNames]) ?><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($faqs): ?>
<section class="section" aria-labelledby="h-faq">
  <div class="container faq-sec">
    <div class="section-head"><p class="eyebrow">Questions</p><h2 id="h-faq"><?= e($name) ?> — common questions</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="accordion" data-reveal>
      <?php foreach ($faqs as $i => $f): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($f['q']) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= nl2br(pt($f['a'])) ?></div></details><?php endforeach; ?>
    </div>
    <script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => pt($f['a'])]], $faqs)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </div>
</section>
<?php endif; ?>

<?php if ($others): ?>
<section class="section section--tight" aria-labelledby="h-other">
  <div class="container">
    <h2 class="topic-more__title" id="h-other">Other study levels</h2>
    <ul class="topic-more topic-more--3" role="list">
      <?php foreach ($others as $l): ?><li><a class="topic-more__link" href="/study-levels/<?= e($l['slug']) ?>"><span class="icon-circle"><?= icon($l['icon'] ?: 'graduation-cap') ?></span><span><b><?= e($l['name']) ?></b><small><?= e(html_entity_decode(pt($l['short_text'] ?? ''), ENT_QUOTES)) ?></small></span><?= icon('arrow-right') ?></a></li><?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
