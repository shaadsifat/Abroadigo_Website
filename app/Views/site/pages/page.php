<?php
/** A page built with the section builder (PLAN 6.1 "Page with sections"). */
use App\Services\Sections;

$this->layout('site/layout', []);
$crumbs = $page['slug'] === '' ? [] : [['Home', '/'], [$page['title'], null]];
$first = $sections[0]['type'] ?? null;
$hasH1 = false;
foreach ($sections as $s) {
    if (!empty($s['visible']) && in_array($s['type'], ['page_header', 'intro'], true)) { $hasH1 = true; break; }
}
?>
<?php if (!$hasH1 && $page['slug'] !== ''): ?>
  <?= $this->partial('site/sections/page_header', ['d' => array_replace(Sections::defaults('page_header'), ['title' => $page['title']]), 'bg' => 'white', 'anchor' => '', 'context' => ['crumbs' => $crumbs, 'title' => $page['title']]]) ?>
<?php endif; ?>
<?= Sections::render($sections, !empty($preview), ['crumbs' => $crumbs, 'title' => $page['title']]) ?>
<?php if (!empty($schemaExtra)): ?>
  <script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script>
<?php endif; ?>
