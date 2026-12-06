<?php
/** Breadcrumb with BreadcrumbList JSON-LD. $crumbs = [['Home', '/'], ['Universities', '/universities'], ['Taylor's', null]] */
if (empty($crumbs)) {
    return;
}
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => []];
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
  <ol>
    <?php foreach ($crumbs as $i => [$label, $href]):
        $last = $i === array_key_last($crumbs);
        $ld['itemListElement'][] = array_filter(['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => $href ? url($href) : null]);
    ?>
      <li><?php if ($last || !$href): ?><span aria-current="page"><?= e($label) ?></span><?php else: ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php endif; ?></li>
    <?php endforeach; ?>
  </ol>
</nav>
<script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
