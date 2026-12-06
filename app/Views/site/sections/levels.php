<?php
/** S5 Choose your path: the study levels (brochure 02). Cards come from Study Levels. */
use App\Services\Sections;
use App\Services\SiteData;

$levels = SiteData::levels();
if (!$levels) { return; }
$btn = Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <ol class="levels" role="list">
      <?php foreach ($levels as $i => $l): ?>
        <li class="card card--hover level" data-reveal style="--d:<?= $i % 3 ?>">
          <span class="level__num"><?= sprintf('%02d', $i + 1) ?></span>
          <span class="icon-circle level__icon"><?= icon($l['icon'] ?: 'graduation-cap') ?></span>
          <h3 class="level__name"><a class="card__link" href="/study-levels/<?= e($l['slug']) ?>"><?= e($l['name']) ?></a></h3>
          <?php if ($l['short_text'] !== ''): ?><p><?= e($l['short_text']) ?></p><?php endif; ?>
          <span class="link-arrow">Explore <?= icon('arrow-right') ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
    <?php if ($d['footnote'] !== '' || $btn !== ''): ?>
      <div class="sec-foot">
        <?php if ($d['footnote'] !== ''): ?><p class="footnote"><?= icon('info', 'icon icon--sm') ?><?= e($d['footnote']) ?></p><?php endif; ?>
        <?= $btn ?>
      </div>
    <?php endif; ?>
  </div>
</section>
