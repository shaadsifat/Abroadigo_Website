<?php
/** S3 University logo strip: slow CSS marquee, greyscale → colour on hover, pauses on hover / reduced motion. */
use App\Core\DB;
use App\Services\SiteData;

$unis = DB::all("SELECT id, slug, name, short_name, logo_media_id FROM universities WHERE status = 'published' ORDER BY sort_order, name");
if (!$unis) { return; }
$eb = (string) $d['eyebrow'];
?>
<?= $this->partial('site/sections/_open', ['extra' => 'section--tight logos-sec']) ?>
  <div class="container">
    <?php if ($eb !== ''): ?><p class="eyebrow logos-sec__eyebrow"><?= e($eb) ?></p><?php endif; ?>
  </div>
  <div class="marquee marquee--logos" role="region" aria-label="<?= e($eb !== '' ? $eb : 'Universities') ?>">
    <div class="marquee__track">
      <?php foreach ([0, 1] as $copy): foreach ($unis as $u): $logo = media_picture($u['logo_media_id'] ? (int) $u['logo_media_id'] : null, 'uni_logo', ['sizes' => '40px', 'alt' => '']); ?>
        <a class="marquee__item" href="/universities/<?= e($u['slug']) ?>"<?= $copy ? ' aria-hidden="true" tabindex="-1"' : '' ?>>
          <?php if ($logo !== ''): ?><span class="marquee__logo"><?= $logo ?></span><?php else: ?><span class="monogram monogram--sm"><?= e(SiteData::monogram($u)) ?></span><?php endif; ?>
          <?= e($u['name']) ?>
        </a>
      <?php endforeach; endforeach; ?>
    </div>
  </div>
</section>
