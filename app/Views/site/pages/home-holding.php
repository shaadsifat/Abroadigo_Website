<?php
/** Temporary home page using the real layout. The full home page (slider, sections) arrives in Phase 5. */
use App\Services\SiteData;

$this->layout('site/layout', ['title' => (string) setting('general.site_name', 'Abroadigo Education')]);
$route = 'M128 150 C 160 210, 230 190, 262 268';
?>
<section class="hero">
  <?= $this->partial('site/partials/flight', ['class' => 'hero__path', 'vb' => '0 0 1400 640', 'd' => 'M-40 560 C 240 420, 420 600, 700 420 S 1160 120, 1460 90', 'dur' => 16]) ?>
  <div class="container hero__grid">
    <div>
      <p class="eyebrow" data-reveal><span class="eyebrow__num">01</span> Bangladesh → Malaysia</p>
      <h1 class="display" data-reveal style="--d:1"><?= e((string) setting('general.tagline', 'Your next chapter starts here.')) ?></h1>
      <p class="lead" data-reveal style="--d:2"><?= pt((string) setting('general.subline', '')) ?></p>
      <div class="btn-row btn-row--stack" data-reveal style="--d:3">
        <a class="btn btn-primary btn--lg" href="/contact#form" data-magnetic>Book a Free Consultation <?= icon('arrow-right', 'icon btn__arrow') ?></a>
        <?= wa_button('Chat on WhatsApp', null, 'btn--lg', ['wa-source' => 'hero']) ?>
      </div>
      <ul class="hero__trust" data-reveal style="--d:4">
        <li><?= icon('circle-check') ?>Free first consultation</li>
        <li><?= icon('circle-check') ?>Guidance from application to arrival</li>
        <li><?= icon('circle-check') ?>Office in Khulna</li>
      </ul>
    </div>

    <div class="hero__visual" data-reveal="zoom" style="--d:2">
      <div class="hero__globe">
        <span class="hero__orbit" aria-hidden="true"></span>
        <svg viewBox="0 0 400 400" aria-hidden="true" focusable="false">
          <defs>
            <clipPath id="globeClip"><circle cx="200" cy="200" r="198"/></clipPath>
            <pattern id="globeDots" width="9" height="9" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="#1A5FA8" opacity=".28"/></pattern>
          </defs>
          <g clip-path="url(#globeClip)">
            <rect width="400" height="400" fill="url(#globeDots)"/>
            <g fill="none" stroke="#fff" stroke-width="1.2" opacity=".8">
              <ellipse cx="200" cy="200" rx="198" ry="60"/><ellipse cx="200" cy="200" rx="198" ry="130"/>
              <ellipse cx="200" cy="200" rx="60" ry="198"/><ellipse cx="200" cy="200" rx="130" ry="198"/>
              <path d="M0 200 H400 M200 0 V400"/>
            </g>
          </g>
          <path class="flight__path" d="<?= $route ?>" style="stroke:#DC0D1D;opacity:.7"/>
          <circle class="flight__dot flight__dot--pulse" cx="128" cy="150" r="7"/><circle cx="128" cy="150" r="5" fill="#093561" stroke="#fff" stroke-width="2"/>
          <circle class="flight__dot flight__dot--pulse" cx="262" cy="268" r="7" style="fill:#DC0D1D"/><circle cx="262" cy="268" r="5" fill="#DC0D1D" stroke="#fff" stroke-width="2"/>
          <g class="flight__plane" style="offset-path: path('<?= $route ?>'); animation-duration: 6s"><path transform="scale(.8)" d="M14 0 L-2 -3 L-8 -12 L-11 -12 L-6 -3 L-12 -2 L-15 -6 L-17 -6 L-15 0 L-17 6 L-15 6 L-12 2 L-6 3 L-11 12 L-8 12 L-2 3 Z"/></g>
        </svg>
      </div>
      <span class="float-chip hero__chip1"><span class="icon-circle"><?= icon('map-pin') ?></span><span>Khulna<small>Where we meet you</small></span></span>
      <span class="float-chip hero__chip2"><span class="icon-circle icon-circle--red"><?= icon('plane-landing') ?></span><span>Kuala Lumpur<small>Where you land</small></span></span>
      <span class="float-chip hero__chip3"><span class="icon-circle" style="background:#E7F7EE;color:#11703A"><?= brand_icon('whatsapp') ?></span><span>WhatsApp support<small>Every step of the way</small></span></span>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="section-head section-head--center">
      <p class="eyebrow"><span class="eyebrow__num">02</span> Universities</p>
      <h2>Explore <?= count($unis) ?> universities in Malaysia</h2>
      <span class="bar" data-reveal></span>
    </div>
    <div class="marquee" aria-label="Universities">
      <div class="marquee__track">
        <?php foreach ([0, 1] as $copy): foreach ($unis as $u): ?>
          <a class="marquee__item" href="/universities/<?= e($u['slug']) ?>"<?= $copy ? ' aria-hidden="true" tabindex="-1"' : '' ?>><span class="monogram monogram--sm"><?= e(SiteData::monogram($u)) ?></span><?= e($u['name']) ?></a>
        <?php endforeach; endforeach; ?>
      </div>
    </div>
  </div>
</section>
