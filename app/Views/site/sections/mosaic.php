<?php
/** S11 Feel at home: 3–4 photo mosaic + title + bullet points (brochure 06–07). Square crops keep people whole. */
use App\Services\Sections;

$imgs = [];
foreach ($d['images'] ?? [] as $row) {
    $h = media_picture(($row['image'] ?? null) ? (int) $row['image'] : null, 'mosaic_1x1', ['sizes' => '(max-width: 899px) 50vw, 300px']);
    if ($h !== '') { $imgs[] = $h; }
}
$points = array_values(array_filter($d['points'] ?? [], static fn ($p) => ($p['text'] ?? '') !== ''));
if (!$imgs && !$points) { return; }
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container mosaic<?= $imgs ? ' mosaic--' . count($imgs) : ' mosaic--none' ?>">
    <?php if ($imgs): ?>
      <div class="mosaic__grid">
        <?php foreach ($imgs as $i => $h): ?><div class="mosaic__cell media-frame" data-reveal="zoom" style="--d:<?= $i ?>"><?= $h ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>
    <div class="mosaic__copy">
      <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
      <?php if ($points): ?>
        <ul class="ticks">
          <?php foreach ($points as $i => $p):
              $parts = preg_split('/\s+[–—-]\s+/u', $p['text'], 2); ?>
            <li data-reveal style="--d:<?= $i ?>"><span class="ticks__icon"><?= icon('check') ?></span><span><?php if (count($parts) === 2): ?><strong><?= e($parts[0]) ?></strong> — <?= e($parts[1]) ?><?php else: ?><?= e($p['text']) ?><?php endif; ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <?php if ($d['closing'] !== ''): ?><p class="mosaic__closing" data-reveal><?= e($d['closing']) ?></p><?php endif; ?>
    </div>
  </div>
</section>
