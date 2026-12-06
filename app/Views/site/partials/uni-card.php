<?php
/**
 * University card (PLAN 4.5 card-university). Vars: $u (Catalog row), $i (index for reveal delay),
 * $compare (bool: show "Add to compare"), $levelNames (id => name, optional), $heading (h2|h3)
 */
$compare ??= false;
$heading ??= 'h3';
$levelNames ??= [];
$imgId = $u['card_media_id'] ?: null;
$cover = $imgId ? media_picture((int) $imgId, 'uni_card', ['alt' => '']) : ($u['cover_media_id'] ? media_picture((int) $u['cover_media_id'], 'uni_cover', ['alt' => '', 'sizes' => '(max-width:767px) 100vw, 400px']) : '');
$logo = $u['logo_media_id'] ? media_picture((int) $u['logo_media_id'], 'uni_logo', ['alt' => '', 'sizes' => '52px']) : '';
$lv = array_values(array_intersect_key($levelNames, array_flip($u['levels'] ?? [])));
$city = trim((string) ($u['city'] ?? ''));
?>
<article class="card card--hover card-uni" data-reveal style="--d:<?= ($i ?? 0) % 3 ?>" data-uni="<?= e($u['slug']) ?>">
  <div class="card__media">
    <?php if ($cover !== ''): ?><?= $cover ?><?php else: ?>
      <div class="card-uni__ph" aria-hidden="true"><svg viewBox="0 0 200 100"><path d="M10 80 C 60 50, 90 90, 130 50 S 180 20, 195 15" fill="none" stroke="#1A5FA8" stroke-width="1.5" stroke-dasharray="2 6" stroke-linecap="round"/><circle cx="195" cy="15" r="3" fill="#DC0D1D"/></svg></div>
    <?php endif; ?>
    <span class="card-uni__badge monogram<?= $logo !== '' ? ' monogram--logo' : '' ?>"><?= $logo !== '' ? $logo : e($u['monogram'] ?? \App\Services\SiteData::monogram($u)) ?></span>
  </div>
  <div class="card__body">
    <<?= $heading ?> class="card__title"><a class="card__link" href="/universities/<?= e($u['slug']) ?>"><?= e($u['name']) ?></a></<?= $heading ?>>
    <p class="card-uni__city"><?= icon('map-pin', 'icon icon--sm') ?><?= e($city !== '' ? $city . ', Malaysia' : 'Malaysia') ?></p>
    <?php if ($lv): ?><ul class="chips card-uni__chips" aria-label="Study levels"><?php foreach (array_slice($lv, 0, 3) as $l): ?><li class="chip chip--outline"><?= e($l) ?></li><?php endforeach; ?><?= count($lv) > 3 ? '<li class="chip chip--outline">+' . (count($lv) - 3) . '</li>' : '' ?></ul><?php endif; ?>
    <?php if (($u['card_excerpt'] ?? '') !== ''): ?><p class="card-uni__excerpt"><?= pt($u['card_excerpt']) ?></p><?php endif; ?>
    <div class="card-uni__foot">
      <span class="link-arrow">View university <?= icon('arrow-right') ?></span>
      <?php if ($compare): ?>
        <button class="cmp-toggle" type="button" data-cmp-add="<?= e($u['slug']) ?>" data-cmp-name="<?= e($u['name']) ?>" aria-pressed="false" hidden><?= icon('plus', 'icon cmp-toggle__plus') ?><?= icon('check', 'icon cmp-toggle__check') ?><span>Compare</span></button>
      <?php endif; ?>
    </div>
  </div>
</article>
