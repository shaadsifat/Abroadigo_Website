<?php
/** Announcement strip + top utility bar + sticky header with dropdowns and mega menus (PLAN 5.1–5.2). */
use App\Services\SiteData;

$menu = SiteData::headerMenu();
$social = SiteData::social();
$annOn = (bool) setting('layout.announce_enabled', false) && trim((string) setting('layout.announce_text', '')) !== '';
$annLink = trim((string) setting('layout.announce_link_url', ''));
$annLabel = trim((string) setting('layout.announce_link_label', ''));
$annIsWa = strtolower($annLink) === 'whatsapp';
// No manual announcement? A notice switched to "Show in the announcement bar" uses the same strip (PLAN 6.12).
$barNotice = !$annOn ? \App\Services\Blog::barNotice() : null;
?>
<?php if ($barNotice): ?>
<div class="announce announce--notice" role="region" aria-label="Announcement" data-id="n-<?= e($barNotice['slug']) ?>">
  <div class="container container--wide announce__inner">
    <span><span class="announce__tag"><?= e(\App\Services\Blog::NOTICE_TYPES[$barNotice['type']] ?? 'Notice') ?></span><?= e(ptx($barNotice['title'])) ?> - <a href="/notices/<?= e($barNotice['slug']) ?>">Read more</a></span>
    <button class="announce__close" type="button" aria-label="Close announcement"><?= icon('x', 'icon icon--sm') ?></button>
  </div>
</div>
<?php endif; ?>
<?php if ($annOn): ?>
<div class="announce" role="region" aria-label="Announcement" data-id="<?= e(substr(md5((string) setting('layout.announce_text')), 0, 8)) ?>">
  <div class="container container--wide announce__inner">
    <span><?= pt((string) setting('layout.announce_text')) ?>
      <?php if ($annLink !== '' && $annLabel !== ''): ?>
        - <a href="<?= e(resolve_link($annLink)) ?>"<?= $annIsWa ? ' target="_blank" rel="noopener" data-wa data-wa-source="announcement"' : '' ?>><?= e($annLabel) ?></a>
      <?php endif; ?>
    </span>
    <button class="announce__close" type="button" aria-label="Close announcement"><?= icon('x', 'icon icon--sm') ?></button>
  </div>
</div>
<?php endif; ?>

<div class="topbar">
  <div class="container container--wide topbar__inner">
    <div class="topbar__group">
      <a href="/contact#office"><?= icon('map-pin') ?><?= e((string) setting('contact.address_short', 'Rupsha Plaza, K.D.A. Avenue, Khulna')) ?></a>
      <span class="hide-md"><?= icon('clock') ?><?= e((string) setting('contact.hours_short', 'Sat–Thu 10:00–19:00')) ?></span>
    </div>
    <div class="topbar__group">
      <a href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" data-wa data-wa-source="topbar"><?= brand_icon('whatsapp', 'icon icon--brand') ?><?= e(wa_display()) ?></a>
      <?php if ($email = (string) setting('contact.email', '')): ?>
        <a class="hide-md" href="mailto:<?= e($email) ?>"><?= icon('mail') ?><?= e($email) ?></a>
      <?php endif; ?>
      <?php if ($social): ?>
        <div class="topbar__social">
          <?php foreach ($social as $s): ?>
            <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener me" aria-label="Abroadigo on <?= e($s['label']) ?>"><?= brand_icon($s['key']) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="header-sentinel" aria-hidden="true"></div>
<header class="site-header">
  <div class="container container--wide site-header__inner">
    <a class="brand" href="/" aria-label="Abroadigo Education - home">
      <picture>
        <source type="image/avif" srcset="/assets/brand/logo-186.avif 1x, /assets/brand/logo-372.avif 2x">
        <source type="image/webp" srcset="/assets/brand/logo-186.webp 1x, /assets/brand/logo-372.webp 2x">
        <img src="/assets/brand/logo-186.png" width="186" height="44" alt="Abroadigo Education">
      </picture>
    </a>

    <nav class="nav" aria-label="Main">
      <ul class="nav__list">
        <?php foreach ($menu as $i => $item):
            $type = $item['type'] ?? 'link';
            $active = is_current($item['url']);
            $pid = 'menu-panel-' . $i;
            if (!empty($item['mobile_only'])) { continue; }
        ?>
          <?php if ($type === 'link'): ?>
            <li class="nav__item">
              <a class="nav__link" href="<?= e($item['url']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                <?= e($item['label']) ?><?php if (!empty($item['dot'])): ?><span class="nav__dot" title="New notice"></span><span class="sr-only">(new)</span><?php endif; ?>
              </a>
            </li>
          <?php else: ?>
            <li class="nav__item<?= str_starts_with($type, 'mega') ? ' nav__item--mega' : '' ?>">
              <button class="nav__link<?= $active ? ' is-active' : '' ?>" type="button" aria-expanded="false" aria-controls="<?= $pid ?>" data-menu>
                <?= e($item['label']) ?><?= icon('chevron-down') ?>
              </button>

              <?php if ($type === 'dropdown'): ?>
                <div class="panel panel--drop" id="<?= $pid ?>">
                  <?php foreach ($item['children'] as $c): ?>
                    <a class="drop-link" href="<?= e($c['url']) ?>">
                      <span class="icon-circle"><?= icon($c['icon'] ?? 'arrow-right') ?></span>
                      <span><b><?= e($c['label']) ?></b><?php if (!empty($c['desc'])): ?><small><?= e($c['desc']) ?></small><?php endif; ?></span>
                    </a>
                  <?php endforeach; ?>
                  <?php if (!in_array($item['url'], array_column($item['children'], 'url'), true)): ?><a class="drop-link drop-link--all" href="<?= e($item['url']) ?>">
                    <span class="link-arrow">All <?= e(strtolower($item['label'])) ?> <?= icon('arrow-right') ?></span>
                  </a><?php endif; ?>
                </div>

              <?php elseif ($type === 'mega_study'): ?>
                <div class="panel panel--mega" id="<?= $pid ?>">
                  <div class="mega">
                    <?php foreach (SiteData::studyMega() as $title => $links): ?>
                      <div>
                        <p class="mega__title"><?= e($title) ?></p>
                        <ul class="mega__list<?= isset($links[0]['desc']) ? ' mega__list--rich' : '' ?>">
                          <?php foreach ($links as $l): ?>
                            <?php if (isset($l['desc'])): ?>
                              <li><a href="<?= e($l['url']) ?>"><?= icon($l['icon'] ?? 'chevron-right') ?><span><?= e($l['label']) ?><small><?= pt($l['desc']) ?></small></span></a></li>
                            <?php else: ?>
                              <li><a href="<?= e($l['url']) ?>"><?= icon($l['icon'] ?? 'chevron-right') ?><?= e($l['label']) ?></a></li>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </ul>
                        <?php if ($all = SiteData::studyMegaAll()[$title] ?? null): ?><a class="mega__all link-arrow" href="<?= e($all[1]) ?>"><?= e($all[0]) ?> <?= icon('arrow-right') ?></a><?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                    <div class="mega-promo">
                      <svg class="mega-promo__art" viewBox="0 0 300 260" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                        <path d="M-10 230 C 60 160, 120 220, 180 140 S 270 40, 320 20" fill="none" stroke="#2F6FB8" stroke-width="2" stroke-dasharray="2 9" stroke-linecap="round"/>
                        <circle cx="250" cy="52" r="34" fill="#0E4A85"/><circle cx="250" cy="52" r="58" fill="none" stroke="#0E4A85"/>
                        <g transform="translate(268 34) rotate(-28)"><path d="M14 0 L-2 -3 L-8 -12 L-11 -12 L-6 -3 L-12 -2 L-15 -6 L-17 -6 L-15 0 L-17 6 L-15 6 L-12 2 L-6 3 L-11 12 L-8 12 L-2 3 Z" fill="#DC0D1D"/></g>
                      </svg>
                      <h3>Not sure where to start?</h3>
                      <p>Tell us your results and goals. A counsellor will suggest options that fit - free.</p>
                      <?= wa_button('Chat on WhatsApp', null, 'btn--sm', ['wa-source' => 'mega_study']) ?>
                    </div>
                  </div>
                </div>

              <?php elseif ($type === 'mega_universities'): $unis = SiteData::universities(); ?>
                <div class="panel panel--mega" id="<?= $pid ?>">
                  <p class="mega__title">Universities we guide students to</p>
                  <div class="mega-unis">
                    <?php foreach ($unis as $u):
                      $logo = $u['logo_media_id'] ? media_picture((int) $u['logo_media_id'], 'uni_logo', ['alt' => '', 'sizes' => '64px', 'loading' => 'lazy', 'class' => 'mu__img']) : ''; ?>
                      <a class="mu" href="/universities/<?= e($u['slug']) ?>">
                        <span class="mu__logo"><?= $logo !== '' ? $logo : '<span class="monogram">' . e(SiteData::monogram($u)) . '</span>' ?></span>
                        <span class="mu__txt"><span class="mu__name"><?= e($u['name']) ?></span><?php if (($u['city'] ?? '') !== ''): ?><small class="mu__city"><?= e($u['city']) ?></small><?php endif; ?></span>
                      </a>
                    <?php endforeach; ?>
                  </div>
                  <div class="mega__foot">
                    <a class="link-arrow" href="/universities">View all <?= count($unis) ?> universities <?= icon('arrow-right') ?></a>
                    <a class="wa-inline" href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" data-wa data-wa-source="mega_universities"><?= brand_icon('whatsapp') ?>Compare options with a counsellor</a>
                  </div>
                </div>
              <?php endif; ?>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="header-actions">
      <a class="btn btn-icon btn-wa-icon header-wa" href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" data-wa data-wa-source="header"><?= brand_icon('whatsapp') ?></a>
      <a class="btn btn-primary btn-cta" href="/contact#form" data-magnetic>Free Consultation</a>
      <button class="burger" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="drawer">
        <span class="burger__lines" aria-hidden="true"><span></span><span></span><span></span></span>
      </button>
    </div>
  </div>
</header>
