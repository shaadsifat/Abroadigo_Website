<?php
/**
 * Field of study page (PLAN 6.6): hero image, overview, example subjects (chips), career
 * directions, universities teaching this field, other fields, CTA. Vars: $p, $def, $levelNames, $fieldNames
 */
use App\Services\Catalog;

$this->layout('site/layout', ['bodyClass' => 'page-field']);
$name = (string) $p['name'];
$crumbs = [['Home', '/'], ['Fields of Study', '/fields-of-study'], [$name, null]];
$wa = "Hi Abroadigo, I'm interested in studying " . $name . ' in Malaysia. Please guide me.';
$unis = Catalog::forField((int) $p['id']);
$faqs = $p['faqs'] ?? [];
$lines = static fn ($v) => array_values(array_filter(array_map(static fn ($l) => trim(html_entity_decode(pt($l), ENT_QUOTES)), explode("\n", (string) $v)), static fn ($l) => $l !== ''));
$subjects = $lines($p['example_subjects'] ?? '');
$careers = $lines($p['career_directions'] ?? '');
$skills = $lines($p['skills'] ?? '');
// Page photo: the 4:5 page image if set, else the home page photo (4:3).
$img = media_picture($p['image_media_id'] ?? null, 'field_tile_4x5', ['alt' => '', 'priority' => true, 'sizes' => '(max-width: 899px) 100vw, 420px']);
$imgWide = $img === '' ? media_picture(!empty($p['card_media_id']) ? (int) $p['card_media_id'] : null, 'field_card', ['alt' => '', 'priority' => true, 'class' => 'ic__img', 'sizes' => '(max-width: 899px) 92vw, 560px']) : '';
$isResearch = $p['slug'] === 'postgraduate-research';
$uniUrl = $unis ? '/universities?field[]=' . (int) $p['id'] : '/universities';
$allUnis = Catalog::universities();
$others = array_values(array_filter(Catalog::fields(), static fn ($f) => (int) $f['id'] !== (int) $p['id']));
?>
<section class="page-hero page-hero--media field-hero">
  <?= $this->partial('site/partials/flight', ['class' => 'page-hero__path', 'vb' => '0 0 720 300', 'd' => 'M20 260 C 180 200, 260 280, 400 170 S 620 40, 700 30', 'from' => [20, 260], 'to' => [700, 30], 'dur' => 12]) ?>
  <div class="container page-hero__grid">
    <div>
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
      <p class="eyebrow">Field of study</p>
      <h1><?= e($name) ?></h1>
      <?php if (($p['subtitle'] ?? '') !== ''): ?><p class="lead"><?= pt($p['subtitle']) ?></p><?php endif; ?>
      <div class="btn-row page-hero__btns">
        <?= wa_button('Ask on WhatsApp', $wa, 'btn--lg', ['wa-ctx' => 'field']) ?>
        <a class="btn btn-secondary btn--lg" href="<?= e($uniUrl) ?>">Browse universities</a>
      </div>
    </div>
    <div class="field-hero__media">
      <?php if ($imgWide !== ''): ?>
        <div class="ic fh-ic">
          <span class="ic__back" aria-hidden="true"></span>
          <span class="ic__dots" aria-hidden="true"></span>
          <figure class="ic__main" data-reveal="zoom"><?= $imgWide ?></figure>
          <span class="fh-badge" aria-hidden="true"><?= icon($p['icon'] ?: 'compass') ?></span>
          <?php if ($subjects): ?><p class="ic__badge ic__badge--bottom" data-reveal style="--d:3"><span class="ic__bi ic__bi--red"><?= icon('book-open') ?></span><?= count($subjects) ?> subjects to explore</p><?php endif; ?>
        </div>
      <?php elseif ($img !== ''): ?><div class="media-frame"><?= $img ?></div><?php else: ?>
        <div class="tile tile--art field-hero__art" aria-hidden="true"><span class="tile__art"><svg class="tile__deco" viewBox="0 0 200 250" preserveAspectRatio="xMidYMid slice"><circle cx="160" cy="40" r="90" fill="rgb(255 255 255 / .06)"/><path d="M-10 210 C 50 160, 90 230, 140 160 S 200 90, 215 80" fill="none" stroke="rgb(255 255 255 / .28)" stroke-width="1.5" stroke-dasharray="3 7" stroke-linecap="round"/></svg><?= icon($p['icon'] ?: 'compass', 'icon tile__icon') ?></span></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container topic">
    <div class="topic__main">
      <?php if (has_text($p['body'] ?? '')): ?><div class="prose topic__body" data-reveal><h2>Overview</h2><?= rich($p['body']) ?></div><?php endif; ?>
      <?php if ($subjects): ?>
        <div class="topic__block" data-reveal>
          <h2>Example subjects</h2>
          <ul class="chips chips--lg"><?php foreach ($subjects as $s): ?><li class="chip"><?= e($s) ?></li><?php endforeach; ?></ul>
          <p class="uni-note"><?= icon('info', 'icon icon--sm') ?>Subject names and availability differ by university.</p>
        </div>
      <?php endif; ?>
      <?php if ($skills): ?>
        <div class="topic__block" data-reveal>
          <h2>Skills you will build</h2>
          <ul class="fd-skills" role="list"><?php foreach ($skills as $sk): ?><li><span class="fd-skills__ic"><?= icon('check', 'icon icon--sm') ?></span><?= e($sk) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
      <?php if ($careers): ?>
        <div class="topic__block" data-reveal>
          <h2>Where it can lead</h2>
          <ul class="fd-skills fd-skills--careers" role="list"><?php foreach ($careers as $c): ?><li><span class="fd-skills__ic"><?= icon('arrow-up-right', 'icon icon--sm') ?></span><?= e($c) ?></li><?php endforeach; ?></ul>
          <p class="uni-note"><?= icon('info', 'icon icon--sm') ?>Career directions, not promises. Your path depends on your programme, results and experience.</p>
        </div>
      <?php endif; ?>
    </div>
    <aside class="topic__side">
      <div class="card uni-facts">
        <h2 class="uni-facts__title">Plan your next step</h2>
        <dl class="uni-facts__list">
          <div><dt><?= icon('building-2') ?>Universities</dt><dd><?= count($unis) ? count($unis) . ' on this site teach it' : 'Ask us which universities teach it' ?></dd></div>
          <div><dt><?= icon('layers') ?>Levels</dt><dd><?= $isResearch ? "Master's by research and PhD" : 'Diploma to PhD, depending on the university' ?></dd></div>
        </dl>
        <div class="uni-facts__cta"><p>Tell us what you enjoy and your last results. We will shortlist options with you.</p><?= wa_button('Ask a counsellor', $wa, 'btn--block', ['wa-ctx' => 'field']) ?></div>
      </div>
    </aside>
  </div>
</section>

<?= $this->partial('site/partials/uni-cta', ['unis' => $unis ?: $allUnis, 'url' => $uniUrl, 'wa' => $wa]) ?>

<?php if ($unis): ?>
<section class="section section--soft" aria-labelledby="h-unis">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Where to study</p><h2 id="h-unis">Universities teaching <?= e($name) ?></h2><span class="bar" aria-hidden="true"></span></div>
    <div class="grid grid--3">
      <?php foreach ($unis as $i => $u): ?><?= $this->partial('site/partials/uni-card', ['u' => $u, 'i' => $i, 'levelNames' => $levelNames]) ?><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($faqs): ?>
<section class="section" aria-labelledby="h-faq">
  <div class="container faq-sec">
    <div class="section-head"><p class="eyebrow">Questions</p><h2 id="h-faq"><?= e($name) ?>: common questions</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="accordion" data-reveal>
      <?php foreach ($faqs as $i => $f): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($f['q']) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= nl2br(pt($f['a'])) ?></div></details><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($others): ?>
<section class="section section--tight" aria-labelledby="h-other">
  <div class="container">
    <h2 class="topic-more__title" id="h-other">Other fields of study</h2>
    <ul class="topic-more topic-more--3" role="list">
      <?php foreach ($others as $f): ?><li><a class="topic-more__link" href="/fields-of-study/<?= e($f['slug']) ?>"><span class="icon-circle"><?= icon($f['icon'] ?: 'compass') ?></span><span><b><?= e($f['name']) ?></b><small><?= e(html_entity_decode(pt($f['subtitle'] ?? ''), ENT_QUOTES)) ?></small></span><?= icon('arrow-right') ?></a></li><?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
