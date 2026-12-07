<?php
/** Mobile off-canvas drawer (PLAN 5.3). */
use App\Services\SiteData;

$menu = SiteData::headerMenu();
$social = SiteData::social();
?>
<div class="drawer-backdrop" aria-hidden="true"></div>
<div class="drawer" id="drawer" role="dialog" aria-modal="true" aria-label="Menu" aria-hidden="true">
  <div class="drawer__head">
    <picture><source type="image/avif" srcset="/assets/brand/logo-186.avif 1x, /assets/brand/logo-372.avif 2x"><source type="image/webp" srcset="/assets/brand/logo-186.webp 1x, /assets/brand/logo-372.webp 2x"><img src="/assets/brand/logo-186.png" width="135" height="32" alt="Abroadigo Education" loading="lazy"></picture>
    <button class="drawer__close" type="button" aria-label="Close menu" data-drawer-close><?= icon('x') ?></button>
  </div>
  <div class="drawer__body">
    <ul class="mnav">
      <?php foreach ($menu as $i => $item):
          $type = $item['type'] ?? 'link';
          $sid = 'mnav-sub-' . $i;
      ?>
        <li>
          <?php if ($type === 'link'): ?>
            <a class="mnav__row" href="<?= e($item['url']) ?>"<?= is_current($item['url']) ? ' aria-current="page"' : '' ?>>
              <span><?= e($item['label']) ?><?php if (!empty($item['dot'])): ?> <span class="nav__dot" aria-label="new"></span><?php endif; ?></span>
            </a>
          <?php else: ?>
            <button class="mnav__row" type="button" aria-expanded="false" aria-controls="<?= $sid ?>" data-acc>
              <?= e($item['label']) ?><?= icon('chevron-down') ?>
            </button>
            <ul class="mnav__sub" id="<?= $sid ?>" hidden>
              <?php if ($type === 'dropdown'): ?>
                <?php foreach ($item['children'] as $c): ?><li><a href="<?= e($c['url']) ?>"><?= e($c['label']) ?></a></li><?php endforeach; ?>
                <?php if (!in_array($item['url'], array_column($item['children'], 'url'), true)): ?><li><a class="mnav__all" href="<?= e($item['url']) ?>">All <?= e(strtolower($item['label'])) ?></a></li><?php endif; ?>
              <?php elseif ($type === 'mega_study'): ?>
                <?php foreach (SiteData::studyMega() as $title => $links): ?>
                  <li class="mnav__group"><?= e($title) ?></li>
                  <?php foreach ($links as $l): ?><li><a href="<?= e($l['url']) ?>"><?= e($l['label']) ?></a></li><?php endforeach; ?>
                  <?php if ($all = SiteData::studyMegaAll()[$title] ?? null): ?><li><a class="mnav__all" href="<?= e($all[1]) ?>"><?= e($all[0]) ?></a></li><?php endif; ?>
                <?php endforeach; ?>
              <?php elseif ($type === 'mega_universities'): $unis = SiteData::universities(); ?>
                <?php foreach (array_slice($unis, 0, 8) as $u): ?><li><a href="/universities/<?= e($u['slug']) ?>"><?= e($u['name']) ?></a></li><?php endforeach; ?>
                <li><a class="mnav__all" href="/universities">View all <?= count($unis) ?></a></li>
              <?php endif; ?>
            </ul>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="drawer__cta">
      <?= wa_button('Chat on WhatsApp', null, 'btn--block btn--lg', ['wa-source' => 'drawer']) ?>
      <a class="btn btn-primary btn--block btn--lg" href="/contact#form">Free Consultation</a>
    </div>

    <div class="drawer__info">
      <a href="/contact#map"><?= icon('map-pin') ?><span><?= e((string) setting('contact.address', '')) ?></span></a>
      <span><?= icon('clock') ?><span><?= e((string) setting('contact.hours', '')) ?></span></span>
      <?php if ($email = (string) setting('contact.email', '')): ?>
        <a href="mailto:<?= e($email) ?>"><?= icon('mail') ?><span><?= e($email) ?></span></a>
      <?php endif; ?>
      <?php if ($social): ?>
        <div class="social">
          <?php foreach ($social as $s): ?><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener me" aria-label="<?= e($s['label']) ?>"><?= brand_icon($s['key']) ?></a><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
