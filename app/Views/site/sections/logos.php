<?php
/** S3 University gallery ribbon: photo + logo + name cards in a slow marquee.
 *  Photo = the university's Card photo (else Cover photo); logo = its Logo (else monogram).
 *  Pauses on hover/focus; becomes a swipeable row for reduced motion. */
use App\Core\DB;
use App\Services\Sections;
use App\Services\SiteData;

$unis = DB::all("SELECT id, slug, name, short_name, city, logo_media_id, card_media_id, cover_media_id FROM universities WHERE status = 'published' ORDER BY sort_order, name");
if (!$unis) { return; }
$eb = (string) ($d['eyebrow'] ?? '');
$title = trim((string) ($d['title'] ?? ''));
$btn = Sections::button($d['button'] ?? null);
$per = ($d['speed'] ?? 'slow') === 'normal' ? 5 : 8; // seconds per card
?>
<?= $this->partial('site/sections/_open', ['extra' => 'section--tight ugal-sec']) ?>
  <?php if ($eb !== '' || $title !== '' || $btn !== ''): ?>
    <div class="container ugal-sec__head">
      <div>
        <?php if ($eb !== ''): ?><p class="eyebrow"><?= e($eb) ?></p><?php endif; ?>
        <?php if ($title !== ''): ?><h2 class="ugal-sec__title"><?= e($title) ?></h2><?php endif; ?>
      </div>
      <?php if ($btn !== ''): ?><div class="ugal-sec__btn"><?= $btn ?></div><?php endif; ?>
    </div>
  <?php endif; ?>
  <div class="ugal" role="region" aria-label="<?= e($eb !== '' ? $eb : 'Universities') ?>" tabindex="0">
    <div class="ugal__track" style="--dur:<?= count($unis) * $per ?>s">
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
            <?php if (trim((string) $u['city']) !== ''): ?><span class="ucard__city"><?= icon('map-pin', 'icon icon--xs') ?><?= e($u['city']) ?></span><?php endif; ?>
          </span>
          <span class="ucard__go" aria-hidden="true"><?= icon('arrow-up-right') ?></span>
        </a>
      <?php endforeach; endforeach; ?>
    </div>
  </div>
</section>
