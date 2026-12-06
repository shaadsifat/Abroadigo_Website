<?php
/**
 * Service page (PLAN 6.10): hero, what's included, how it works, who it's for, more text,
 * FAQ, related services, WhatsApp CTA "Hi, I need help with {Service}". Vars: $p, $def
 */
use App\Core\DB;
use App\Core\Response;

$this->layout('site/layout', ['bodyClass' => 'page-service']);
$name = (string) $p['title'];
$crumbs = [['Home', '/'], ['Services', '/services'], [$name, null]];
$waRaw = trim((string) ($p['whatsapp_text'] ?? ''));
$wa = $waRaw !== '' ? str_replace('{service}', $name, $waRaw) : 'Hi, I need help with ' . $name . '.';
$included = array_values(array_filter($p['included'] ?? [], static fn ($r) => trim($r['text']) !== ''));
$how = array_values(array_filter($p['how_it_works'] ?? [], static fn ($r) => trim($r['title'] . $r['text']) !== ''));
$who = trim(html_entity_decode(pt($p['who_for'] ?? ''), ENT_QUOTES));
$faqs = $p['faqs'] ?? [];
$img = media_picture($p['image_media_id'] ?? null, 'page_hero', ['alt' => '', 'priority' => true, 'sizes' => '(max-width: 899px) 100vw, 520px']);
$all = DB::all('SELECT id, slug, title, summary, icon, group_key FROM services WHERE is_visible = 1 ORDER BY sort_order, id');
$others = array_values(array_filter($all, static fn ($s) => (int) $s['id'] !== (int) $p['id']));
usort($others, static fn ($a, $b) => (int) ($b['group_key'] === $p['group_key']) <=> (int) ($a['group_key'] === $p['group_key']));
$related = array_slice($others, 0, 3);
$groups = ['before' => 'Before you apply', 'journey' => 'Visa & travel', 'after' => 'After you arrive', 'extra' => 'Extra support'];
?>
<section class="page-hero page-hero--media svc-hero">
  <?= $this->partial('site/partials/flight', ['class' => 'page-hero__path', 'vb' => '0 0 720 300', 'd' => 'M20 260 C 180 200, 260 280, 400 170 S 620 40, 700 30', 'from' => [20, 260], 'to' => [700, 30], 'dur' => 12]) ?>
  <div class="container page-hero__grid">
    <div>
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
      <p class="eyebrow"><?= e($groups[$p['group_key']] ?? 'Service') ?></p>
      <h1><?= e($name) ?></h1>
      <?php if (($p['summary'] ?? '') !== ''): ?><p class="lead"><?= pt($p['summary']) ?></p><?php endif; ?>
      <div class="btn-row page-hero__btns">
        <?= wa_button('Ask on WhatsApp', $wa, 'btn--lg', ['wa-ctx' => 'service']) ?>
        <a class="btn btn-secondary btn--lg" href="/process">See the full process</a>
      </div>
    </div>
    <div class="svc-hero__media">
      <?php if ($img !== ''): ?><div class="page-hero__media"><?= $img ?></div><?php else: ?>
        <div class="svc-hero__art" aria-hidden="true">
          <svg class="svc-hero__orbit" viewBox="0 0 300 300"><circle cx="150" cy="150" r="118" fill="none" stroke="#D5DEEA" stroke-dasharray="3 9" stroke-linecap="round"/><circle cx="150" cy="150" r="78" fill="none" stroke="#E5EAF1"/><circle cx="268" cy="150" r="5" fill="#DC0D1D"/></svg>
          <span class="svc-hero__icon"><?= icon($p['icon'] ?: 'briefcase') ?></span>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container topic">
    <div class="topic__main">
      <?php if ($included): ?>
        <div class="topic__block" data-reveal>
          <h2>What’s included</h2>
          <ul class="svc-incl" role="list">
            <?php foreach ($included as $r): ?><li><span class="ticks__icon"><?= icon('check', 'icon icon--sm') ?></span><?= e(html_entity_decode(pt($r['text']), ENT_QUOTES)) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <?php if ($how): ?>
        <div class="topic__block" data-reveal>
          <h2>How it works</h2>
          <ol class="svc-how">
            <?php foreach ($how as $i => $r): ?>
              <li class="svc-how__step"><span class="svc-how__n" aria-hidden="true"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><div><h3><?= e(html_entity_decode(pt($r['title']), ENT_QUOTES)) ?></h3><?php if (trim($r['text']) !== ''): ?><p><?= e(html_entity_decode(pt($r['text']), ENT_QUOTES)) ?></p><?php endif; ?></div></li>
            <?php endforeach; ?>
          </ol>
        </div>
      <?php endif; ?>
      <?php if (has_text($p['body'] ?? '')): ?><div class="prose topic__body" data-reveal><?= rich($p['body']) ?></div><?php endif; ?>
      <?php if (!$included && !$how && !has_text($p['body'] ?? '')): ?>
        <div class="uni-soon"><span class="icon-circle"><?= icon('message-circle') ?></span><div><h2>Ask us about <?= e($name) ?></h2><p>A counsellor will explain how we help, what you need and the next step — free, on WhatsApp.</p></div></div>
      <?php endif; ?>
    </div>
    <aside class="topic__side">
      <div class="card uni-facts svc-side">
        <?php if ($who !== ''): ?>
          <h2 class="uni-facts__title">Who it’s for</h2>
          <p class="svc-side__who"><?= e($who) ?></p>
        <?php else: ?>
          <h2 class="uni-facts__title">Free guidance</h2>
        <?php endif; ?>
        <div class="uni-facts__cta"><p>Tell us where you are in your journey — we reply on WhatsApp.</p><?= wa_button('Ask a counsellor', $wa, 'btn--block', ['wa-ctx' => 'service-side']) ?></div>
      </div>
    </aside>
  </div>
</section>

<?php if ($faqs): ?>
<section class="section section--soft" aria-labelledby="h-faq">
  <div class="container faq-sec">
    <div class="section-head"><p class="eyebrow">Questions</p><h2 id="h-faq"><?= e($name) ?> — common questions</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="accordion" data-reveal>
      <?php foreach ($faqs as $i => $f): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($f['q']) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= nl2br(pt($f['a'])) ?></div></details><?php endforeach; ?>
    </div>
    <script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => pt($f['a'])]], $faqs)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </div>
</section>
<?php endif; ?>

<?php if ($related): ?>
<section class="section" aria-labelledby="h-rel">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Related</p><h2 id="h-rel">More ways we help</h2><span class="bar" aria-hidden="true"></span></div>
    <div class="grid grid--3">
      <?php foreach ($related as $i => $s): ?><?= $this->partial('site/partials/svc-card', ['s' => $s, 'i' => $i]) ?><?php endforeach; ?>
    </div>
    <div class="sec-foot sec-foot--center"><a class="btn btn-secondary" href="/services">All services <?= icon('arrow-right') ?></a></div>
  </div>
</section>
<?php endif; ?>

<script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Service', 'name' => $name, 'serviceType' => $name,
    'description' => pt($p['summary'] ?? '') ?: null, 'url' => url('/services/' . $p['slug']),
    'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'],
    'provider' => ['@type' => 'EducationalOrganization', 'name' => (string) setting('general.site_name', 'Abroadigo Education'), 'url' => url('/')],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
