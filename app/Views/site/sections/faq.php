<?php
$items = array_values(array_filter($d['items'], static fn ($i) => ($i['q'] ?? '') !== '' && ($i['a'] ?? '') !== ''));
if (!$items) { return; }
$btn = \App\Services\Sections::button($d['button'] ?? null);
$ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($i) => [
    '@type' => 'Question', 'name' => $i['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']],
], $items)];
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container faq-sec">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <div class="accordion" data-reveal>
      <?php foreach ($items as $i => $it): ?>
        <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($it['q']) ?><span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= nl2br(e($it['a'])) ?></div></details>
      <?php endforeach; ?>
    </div>
    <?php if ($btn !== ''): ?><div class="sec-foot"><?= $btn ?></div><?php endif; ?>
  </div>
  <script type="application/ld+json" nonce="<?= e(\App\Core\Response::nonce()) ?>"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</section>
