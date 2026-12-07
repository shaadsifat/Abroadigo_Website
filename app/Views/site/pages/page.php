<?php
/** A page built with the section builder (PLAN 6.1 "Page with sections"). */
use App\Services\Sections;

$this->layout('site/layout', []);
$crumbs = $page['slug'] === '' ? [] : [['Home', '/'], [$page['title'], null]];
$first = $sections[0]['type'] ?? null;
foreach ($sections as $s) {
    // Slide 1 is the LCP image: preload it in <head> (PLAN 19.1).
    if (!empty($s['visible']) && $s['type'] === 'slider') {
        $this->start('head');
        echo \App\Services\SliderService::preload();
        $this->stop();
        break;
    }
}
$hasH1 = false;
foreach ($sections as $s) {
    if (!empty($s['visible']) && in_array($s['type'], ['page_header', 'intro', 'contact_hero'], true)) { $hasH1 = true; break; }
}
?>
<?php if (!$hasH1 && $page['slug'] !== ''): ?>
  <?= $this->partial('site/sections/page_header', ['d' => array_replace(Sections::defaults('page_header'), ['title' => $page['title']]), 'bg' => 'white', 'anchor' => '', 'context' => ['crumbs' => $crumbs, 'title' => $page['title']]]) ?>
<?php endif; ?>
<?php if (!empty($leadWa)):
    $ctx = ['crumbs' => $crumbs, 'title' => $page['title']];
    $head = ($sections[0]['type'] ?? '') === 'page_header' ? [array_shift($sections)] : []; ?>
  <?= Sections::render($head, !empty($preview), $ctx) ?>
  <div class="container" style="margin-top:clamp(24px,4vw,40px)">
    <div class="ty-wa" data-reveal>
      <span class="ty-wa__icon"><?= icon('message-circle') ?></span>
      <div>
        <h2>Continue on WhatsApp<?= !empty($leadName) ? ', ' . e(explode(' ', $leadName)[0]) : '' ?></h2>
        <p>Your message is ready - send it and a counsellor will reply on WhatsApp.</p>
      </div>
      <a class="btn btn-whatsapp btn--lg" href="<?= e(wa_link($leadWa)) ?>" target="_blank" rel="noopener"><span class="wa-dot"><?= brand_icon('whatsapp') ?></span>Open WhatsApp</a>
    </div>
  </div>
  <?= Sections::render($sections, !empty($preview), $ctx) ?>
<?php else: ?>
<?= Sections::render($sections, !empty($preview), ['crumbs' => $crumbs, 'title' => $page['title']]) ?>
<?php endif; ?>
<?php if (!empty($schemaExtra)): ?>
  <script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script>
<?php endif; ?>
