<?php
/** S15 Testimonials: hidden until at least 3 real, permission-confirmed quotes exist (never seeded). */
use App\Core\DB;

$rows = DB::all('SELECT t.student_name, t.programme, t.quote, t.photo_media_id, u.name AS uni
                   FROM testimonials t LEFT JOIN universities u ON u.id = t.university_id
                  WHERE t.is_visible = 1 AND t.permission_confirmed = 1 ORDER BY t.sort_order, t.id LIMIT 6');
if (count($rows) < 3) { return; }
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d, 'center' => true]) ?>
    <div class="grid grid--3">
      <?php foreach ($rows as $i => $t): $ph = media_picture($t['photo_media_id'] ? (int) $t['photo_media_id'] : null, 'team_1x1', ['alt' => '', 'sizes' => '48px']); ?>
        <figure class="card quote" data-reveal style="--d:<?= $i % 3 ?>">
          <?= icon('quote', 'icon quote__mark') ?>
          <blockquote><p><?= e($t['quote']) ?></p></blockquote>
          <figcaption class="quote__who">
            <?php if ($ph !== ''): ?><span class="quote__ph"><?= $ph ?></span><?php endif; ?>
            <span><strong><?= e($t['student_name']) ?></strong><small><?= e(implode(' · ', array_filter([$t['programme'], $t['uni']]))) ?></small></span>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
