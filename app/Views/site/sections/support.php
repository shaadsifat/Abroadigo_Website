<?php
/** S9 Support system: optional 4:5 photo + two-column icon list (brochure 05). */
use App\Services\Sections;

$items = array_values(array_filter($d['items'] ?? [], static fn ($i) => ($i['title'] ?? '') !== ''));
if (!$items) { return; }
$img = media_picture(($d['image'] ?? null) ? (int) $d['image'] : null, 'section_side_4x5', ['sizes' => '(max-width: 899px) 100vw, 440px']);
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container support<?= $img !== '' ? ' support--media' : '' ?>">
    <?php if ($img !== ''): ?><div class="support__media media-frame" data-reveal="left"><?= $img ?></div><?php endif; ?>
    <div>
      <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
      <ol class="support__list" role="list">
        <?php foreach ($items as $i => $it): ?>
          <li class="support__item" data-reveal style="--d:<?= $i % 2 ?>">
            <span class="icon-circle"><?= icon($it['icon'] !== '' ? $it['icon'] : 'check') ?></span>
            <div>
              <h3><span class="support__n"><?= sprintf('%02d', $i + 1) ?></span><?= e($it['title']) ?></h3>
              <?php if ($it['text'] !== ''): ?><p><?= e($it['text']) ?></p><?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php if ($d['footnote'] !== ''): ?><p class="footnote"><?= icon('info', 'icon icon--sm') ?><?= e($d['footnote']) ?></p><?php endif; ?>
    </div>
  </div>
</section>
