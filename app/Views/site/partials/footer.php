<?php
/** Pre-footer CTA band (PLAN 5.4) + footer (PLAN 5.5) + bottom bar + floating WhatsApp. Vars: $hideCta */
use App\Services\SiteData;

$social = SiteData::social();
?>
<?php if (empty($hideCta)): ?>
<section class="pre-footer" aria-labelledby="cta-band-title">
  <div class="container">
    <div class="cta-band" data-reveal="zoom">
      <svg class="cta-band__dots" viewBox="0 0 400 240" aria-hidden="true">
        <defs>
          <pattern id="ctaDots" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.8" fill="currentColor"/></pattern>
          <radialGradient id="ctaFade"><stop offset=".3" stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>
          <mask id="ctaMask"><ellipse cx="200" cy="120" rx="200" ry="120" fill="url(#ctaFade)"/></mask>
        </defs>
        <rect width="400" height="240" fill="url(#ctaDots)" mask="url(#ctaMask)"/>
      </svg>
      <?= $this->partial('site/partials/flight', ['class' => 'cta-band__path', 'vb' => '0 0 1200 400', 'd' => 'M-20 360 C 220 300, 360 380, 560 260 S 900 60, 1240 40', 'dur' => 18]) ?>
      <div>
        <p class="eyebrow"><?= e((string) setting('layout.cta_eyebrow', 'Take the first step')) ?></p>
        <h2 id="cta-band-title"><?= e((string) setting('layout.cta_title', 'Ready when you are.')) ?></h2>
        <p><?= pt((string) setting('layout.cta_text', '')) ?></p>
      </div>
      <div class="btn-row btn-row--stack">
        <?= wa_button('Chat on WhatsApp', null, 'btn--lg', ['wa-source' => 'cta_band']) ?>
        <a class="btn btn-primary btn--lg" href="/contact#form" data-magnetic>Book a Free Consultation <?= icon('arrow-right', 'icon btn__arrow') ?></a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<footer class="site-footer">
  <div class="container">
    <div class="footer__grid">
      <div class="footer__brand">
        <picture>
          <source type="image/avif" srcset="/assets/brand/logo-white-186.avif 1x, /assets/brand/logo-white-372.avif 2x">
          <source type="image/webp" srcset="/assets/brand/logo-white-186.webp 1x, /assets/brand/logo-white-372.webp 2x">
          <img src="/assets/brand/logo-white-186.png" width="186" height="44" alt="Abroadigo Education" loading="lazy">
        </picture>
        <p><?= pt((string) setting('layout.footer_about', '')) ?></p>
        <?php if ($social): ?>
          <div class="social">
            <?php foreach ($social as $s): ?><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener me" aria-label="Abroadigo on <?= e($s['label']) ?>"><?= brand_icon($s['key']) ?></a><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <span class="footer__tag"><?= icon('plane-takeoff') ?>Study in Malaysia from Bangladesh</span>
      </div>

      <?php foreach (SiteData::footerColumns() as $title => $links): ?>
        <div class="footer__col">
          <details open>
            <summary><h2 class="footer__title"><?= e($title) ?></h2><?= icon('chevron-down') ?></summary>
            <ul class="footer__links">
              <?php foreach ($links as [$label, $href]): ?><li><a href="<?= e($href) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
            </ul>
          </details>
        </div>
      <?php endforeach; ?>

      <div class="footer__col">
        <h2 class="footer__title">Contact</h2>
        <ul class="footer__contact">
          <li><?= icon('map-pin') ?><span><?= e((string) setting('contact.address', '')) ?></span></li>
          <li><?= brand_icon('whatsapp', 'icon icon--brand') ?><a href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" data-wa data-wa-source="footer"><?= e(wa_display()) ?> <span class="sr-only">(WhatsApp)</span></a></li>
          <?php if ($email = (string) setting('contact.email', '')): ?><li><?= icon('mail') ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
          <li><?= icon('clock') ?><span><?= e((string) setting('contact.hours', '')) ?></span></li>
          <?php if ($maps = (string) setting('contact.maps_url', '')): ?>
            <li><?= icon('route') ?><a href="<?= e($maps) ?>" target="_blank" rel="noopener">Get directions</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

    <div class="footer__bottom">
      <p class="footer__copy">© <?= date('Y') ?> <?= e((string) setting('general.site_name', 'Abroadigo Education')) ?>. All rights reserved.</p>
      <ul class="footer__legal">
        <?php foreach (SiteData::legalLinks() as [$label, $href]): ?><li><a href="<?= e($href) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
      </ul>
      <p class="footer__disclaimer"><?= pt((string) setting('layout.footer_disclaimer', '')) ?></p>
    </div>
  </div>
</footer>

<nav class="bottombar" aria-label="Quick contact">
  <a class="btn btn-whatsapp" href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" data-wa data-wa-source="bottom_bar"><span class="wa-dot"><?= brand_icon('whatsapp') ?></span>WhatsApp</a>
  <a class="btn btn-primary" href="/contact#form">Free Consultation</a>
</nav>

<div class="wa-float">
  <a class="wa-float__btn" href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp" data-wa data-wa-source="float"><?= brand_icon('whatsapp') ?></a>
  <span class="wa-float__tip" aria-hidden="true">Chat with us</span>
</div>
