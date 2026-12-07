<?php
/** S5 Choose your path (brochure 02): one wide card per study level. Text on the left,
 *  a student photo on the right that fades into the card. Cards come from Study Levels. */
use App\Services\Sections;
use App\Services\SiteData;

$levels = SiteData::levels();
if (!$levels) { return; }
$btn = Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'lv-sec']) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <ol class="lv-grid" role="list">
      <?php foreach ($levels as $i => $l):
        $pic = $l['card_media_id'] ? media_picture((int) $l['card_media_id'], 'level_card', ['alt' => '']) : '';
        $dur = trim(strip_tags(pt($l['typical_duration']))); ?>
        <li class="lv<?= $pic === '' ? ' lv--nophoto' : '' ?>" data-reveal style="--d:<?= $i % 2 ?>">
          <div class="lv__body">
            <div class="lv__head">
              <div class="lv__top">
                <span class="lv__icon"><?= icon($l['icon'] ?: 'graduation-cap') ?></span>
                <span class="lv__num"><?= sprintf('%02d', $i + 1) ?></span>
                <?php if ($dur !== ''): ?><span class="lv__pill"><?= icon('clock', 'icon icon--xs') ?><?= $dur ?></span><?php endif; ?>
              </div>
              <h3 class="lv__name"><a class="card__link" href="/study-levels/<?= e($l['slug']) ?>"><?= e($l['name']) ?></a></h3>
              <?php if (trim((string) $l['short_text']) !== ''): ?><p class="lv__lead"><?= pt($l['short_text']) ?></p><?php endif; ?>
            </div>
            <div class="lv__more">
              <?php if (trim((string) $l['card_desc']) !== ''): ?><p class="lv__desc"><?= pt($l['card_desc']) ?></p><?php endif; ?>
              <span class="link-arrow">Explore this programme <?= icon('arrow-right') ?></span>
            </div>
          </div>
          <?php if ($pic !== ''): ?><figure class="lv__media"><?= $pic ?></figure><?php endif; ?>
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
