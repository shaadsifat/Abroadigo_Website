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
?>
<?= $this->partial('site/sections/page_header', ['d' => $hero, 'bg' => 'white', 'anchor' => '', 'context' => ['crumbs' => $crumbs, 'title' => $name]]) ?>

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
    <ul class="topic-more" role="list">
      <?php foreach ($others as $l): ?><li><a class="topic-more__link" href="/study-levels/<?= e($l['slug']) ?>"><span class="icon-circle"><?= icon($l['icon'] ?: 'graduation-cap') ?></span><span><b><?= e($l['name']) ?></b><small><?= e(html_entity_decode(pt($l['short_text'] ?? ''), ENT_QUOTES)) ?></small></span><?= icon('arrow-right') ?></a></li><?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
