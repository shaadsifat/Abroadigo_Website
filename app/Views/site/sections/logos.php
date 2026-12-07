<?php
/** S3 University gallery ribbon: photo + logo + name + study levels, in an endless strip that scrolls by itself.
 *  Drag with the mouse, swipe, or use the arrows; it pauses only while a card is hovered or touched (ugal.js).
 *  Photo = the university's Featured photo (else Cover photo); logo = its Logo (else monogram). */
use App\Core\DB;
use App\Services\Sections;
use App\Services\SiteData;

$unis = DB::all("SELECT id, slug, name, short_name, city, country, logo_media_id, card_media_id, cover_media_id FROM universities WHERE status = 'published' ORDER BY sort_order, name");
if (!$unis) { return; }
$eb = (string) ($d['eyebrow'] ?? '');
$title = trim((string) ($d['title'] ?? ''));
$btn = Sections::button($d['button'] ?? null);
$per = ($d['speed'] ?? 'slow') === 'normal' ? 5 : 8; // seconds per card
// Study levels per university as short tags.
$short = ['diploma' => 'Diploma', 'bachelors' => "Bachelor's", 'masters' => "Master's", 'phd' => 'PhD'];
$lv = [];
foreach (DB::all('SELECT ul.university_id, l.slug, l.name FROM university_levels ul JOIN programme_levels l ON l.id = ul.level_id AND l.is_visible = 1 ORDER BY l.sort_order') as $r) {
    $lv[(int) $r['university_id']][] = $short[$r['slug']] ?? $r['name'];
}
?>
<?= $this->partial('site/sections/_open', ['extra' => 'section--tight ugal-sec']) ?>
  <?php if ($eb !== '' || $title !== '' || $btn !== ''): ?>
    <div class="container ugal-sec__head">
      <div>
        <?php if ($eb !== ''): ?><p class="eyebrow"><?= e($eb) ?></p><?php endif; ?>
        <?php if ($title !== ''): ?><h2 class="ugal-sec__title"><?= e($title) ?></h2><?php endif; ?>
      </div>
      <div class="ugal-sec__side">
        <?php if ($btn !== ''): ?><div class="ugal-sec__btn"><?= $btn ?></div><?php endif; ?>
        <div class="ugal__nav"><button class="rv__arrow" type="button" data-ugal-prev aria-label="Previous universities"><?= icon('arrow-left') ?></button><button class="rv__arrow" type="button" data-ugal-next aria-label="Next universities"><?= icon('arrow-right') ?></button></div>
      </div>
    </div>
  <?php endif; ?>
  <div class="ugal" role="region" aria-label="<?= e($eb !== '' ? $eb : 'Universities') ?>" tabindex="0" data-js="<?= e(asset('js/ugal.js')) ?>" data-speed="<?= round(300 / $per, 1) ?>">
    <div class="ugal__track">
      <?php foreach ([0, 1] as $copy): foreach ($unis as $u):
        $photoId = (int) ($u['card_media_id'] ?: $u['cover_media_id'] ?: 0);
        $photo = $photoId ? media_picture($photoId, $u['card_media_id'] ? 'uni_card' : 'uni_cover', ['sizes' => '320px', 'alt' => '']) : '';
        $logo = $u['logo_media_id'] ? media_picture((int) $u['logo_media_id'], 'uni_logo', ['sizes' => '48px', 'alt' => '']) : '';
        $mono = SiteData::monogram($u);
      ?>
        <a class="ucard" href="/universities/<?= e($u['slug']) ?>"<?= $copy ? ' aria-hidden="true" tabindex="-1"' : '' ?>>
          <span class="ucard__media">
            <?php if ($photo !== ''): ?><?= $photo ?><?php else: ?>
              <span class="ucard__art" aria-hidden="true">
                <svg viewBox="0 0 320 180" preserveAspectRatio="none"><path d="M-10 150 C 70 120, 110 170, 170 110 S 260 40, 330 30" fill="none" stroke="rgb(255 255 255 / .28)" stroke-width="1.5" stroke-dasharray="4 7"/></svg>
                <span class="ucard__mono"><?= e($mono) ?></span>
              </span>
            <?php endif; ?>
          </span>
          <span class="ucard__logo"><?php if ($logo !== ''): ?><?= $logo ?><?php else: ?><span class="ucard__lm"><?= e($mono) ?></span><?php endif; ?></span>
          <span class="ucard__body">
            <span class="ucard__name"><?= e($u['name']) ?></span>
            <span class="ucard__city"><?= icon('map-pin', 'icon icon--xs') ?><?= e(SiteData::location($u)) ?></span>
            <?php if (!empty($lv[(int) $u['id']])): ?><span class="ucard__lv"><?php foreach ($lv[(int) $u['id']] as $l): ?><span><?= e($l) ?></span><?php endforeach; ?></span><?php endif; ?>
          </span>
          <span class="ucard__go" aria-hidden="true"><?= icon('arrow-up-right') ?></span>
        </a>
      <?php endforeach; endforeach; ?>
    </div>
  </div>
</section>
