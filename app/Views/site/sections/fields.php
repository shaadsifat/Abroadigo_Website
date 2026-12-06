<?php
/** S6 Find your direction: 4:5 field-of-study tiles with a dark gradient caption (brochure 03). */
use App\Core\DB;
use App\Services\Sections;

$fields = DB::all('SELECT id, slug, name, subtitle, icon, image_media_id FROM study_fields WHERE is_visible = 1 ORDER BY sort_order');
if (!$fields) { return; }
$btn = Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <ul class="tiles" role="list">
      <?php foreach ($fields as $i => $f): $img = media_picture($f['image_media_id'] ? (int) $f['image_media_id'] : null, 'field_tile_4x5', ['alt' => '', 'sizes' => '(max-width: 639px) 80vw, (max-width: 1023px) 45vw, 380px']); ?>
        <li class="tile<?= $img === '' ? ' tile--art' : '' ?>" data-reveal style="--d:<?= $i % 3 ?>">
          <?php if ($img !== ''): ?><?= $img ?><?php else: ?>
            <span class="tile__art" aria-hidden="true"><svg class="tile__deco" viewBox="0 0 200 250" preserveAspectRatio="xMidYMid slice"><circle cx="160" cy="40" r="90" fill="rgb(255 255 255 / .06)"/><path d="M-10 210 C 50 160, 90 230, 140 160 S 200 90, 215 80" fill="none" stroke="rgb(255 255 255 / .28)" stroke-width="1.5" stroke-dasharray="3 7" stroke-linecap="round"/></svg><?= icon($f['icon'] ?: 'compass', 'icon tile__icon') ?></span>
          <?php endif; ?>
          <div class="tile__cap">
            <h3 class="tile__title"><a class="tile__link" href="/fields-of-study/<?= e($f['slug']) ?>"><?= e($f['name']) ?></a></h3>
            <?php if ($f['subtitle'] !== ''): ?><p><?= e($f['subtitle']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($d['cta_text'] !== '' || $btn !== ''): ?>
      <div class="sec-foot sec-foot--center">
        <?php if ($d['cta_text'] !== ''): ?><p class="sec-foot__line"><?= e($d['cta_text']) ?></p><?php endif; ?>
        <?= $btn ?>
      </div>
    <?php endif; ?>
  </div>
</section>
