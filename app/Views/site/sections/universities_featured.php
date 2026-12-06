<?php
/** S8 Featured universities: featured ones in featured order; until some are featured, the first N. */
use App\Core\DB;
use App\Services\Sections;
use App\Services\SiteData;

$count = in_array((int) $d['count'], [3, 6, 9], true) ? (int) $d['count'] : 6;
$cols = 'id, slug, name, short_name, city, card_excerpt, logo_media_id, card_media_id';
$unis = DB::all("SELECT $cols FROM universities WHERE status = 'published' AND is_featured = 1 ORDER BY featured_order, sort_order LIMIT $count");
if (!$unis) {
    $unis = DB::all("SELECT $cols FROM universities WHERE status = 'published' ORDER BY sort_order, name LIMIT $count");
}
if (!$unis) { return; }
$btn = Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <div class="grid grid--3 snap-row">
      <?php foreach ($unis as $i => $u):
          $cover = media_picture($u['card_media_id'] ? (int) $u['card_media_id'] : null, 'uni_card', ['alt' => '']);
          $logo = media_picture($u['logo_media_id'] ? (int) $u['logo_media_id'] : null, 'uni_logo', ['alt' => '', 'sizes' => '52px']); ?>
        <article class="card card--hover card-uni" data-reveal style="--d:<?= $i % 3 ?>">
          <div class="card__media">
            <?php if ($cover !== ''): ?><?= $cover ?><?php else: ?>
              <div class="card-uni__ph"><svg viewBox="0 0 200 100" aria-hidden="true"><path d="M10 80 C 60 50, 90 90, 130 50 S 180 20, 195 15" fill="none" stroke="#1A5FA8" stroke-width="1.5" stroke-dasharray="2 6" stroke-linecap="round"/><circle cx="195" cy="15" r="3" fill="#DC0D1D"/></svg></div>
            <?php endif; ?>
            <span class="card-uni__badge monogram"><?= $logo !== '' ? $logo : e(SiteData::monogram($u)) ?></span>
          </div>
          <div class="card__body">
            <h3 class="card__title"><a class="card__link" href="/universities/<?= e($u['slug']) ?>"><?= e($u['name']) ?></a></h3>
            <p class="card-uni__city"><?= icon('map-pin', 'icon icon--sm') ?><?= e(trim(($u['city'] ?? '') !== '' ? $u['city'] . ', Malaysia' : 'Malaysia')) ?></p>
            <?php if (($u['card_excerpt'] ?? '') !== ''): ?><p class="card-uni__excerpt"><?= pt($u['card_excerpt']) ?></p><?php endif; ?>
            <span class="link-arrow">View university <?= icon('arrow-right') ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if ($btn !== ''): ?><div class="sec-foot sec-foot--center"><?= $btn ?></div><?php endif; ?>
  </div>
</section>
