<?php
/** Contact page top (holds the page H1): heading, lead and three quick ways to reach us (from Settings → Contact),
 *  with a student + city photo collage on the right. */
$main = media_picture(isset($d['image']) ? (int) $d['image'] : null, 'contact_main', ['class' => 'ic__img', 'priority' => true, 'sizes' => '(max-width: 899px) 92vw, 560px']);
$small = media_picture(isset($d['image_small']) ? (int) $d['image_small'] : null, 'contact_small', ['class' => 'ic__img', 'sizes' => '(max-width: 899px) 40vw, 250px']);
$bTop = trim((string) ($d['badge_top'] ?? ''));
$bBot = trim((string) ($d['badge_bottom'] ?? ''));
$email = (string) setting('contact.email', '');
$addr = (string) setting('contact.address_short', '');
$hours = (string) setting('contact.hours_short', '');
?>
<?= $this->partial('site/sections/_open', ['extra' => 'home-intro ch-sec']) ?>
  <?= $this->partial('site/partials/flight', ['class' => 'home-intro__path', 'vb' => '0 0 1200 520', 'd' => 'M-20 470 C 220 380, 330 520, 560 330 S 900 90, 1220 60', 'from' => [-20, 470], 'to' => [1220, 60], 'dur' => 16]) ?>
  <div class="container home-intro__grid<?= $main === '' ? ' home-intro__grid--solo' : '' ?>">
    <div class="home-intro__copy">
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $context['crumbs'] ?? []]) ?>
      <?php if (($d['eyebrow'] ?? '') !== ''): ?><p class="eyebrow home-intro__eyebrow"><?= icon('message-circle', 'icon icon--sm') ?><?= e($d['eyebrow']) ?></p><?php endif; ?>
      <h1 class="home-intro__title"><?= e($d['title'] ?? '') ?></h1>
      <?php if (($d['lead'] ?? '') !== ''): ?><p class="home-intro__lead"><?= e($d['lead']) ?></p><?php endif; ?>
      <div class="ch-ways">
        <a class="ch-way ch-way--wa" href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" data-wa data-wa-source="contact_hero" data-reveal>
          <span class="ch-way__ic"><?= brand_icon('whatsapp') ?></span>
          <span class="ch-way__t"><b>WhatsApp</b><small><?= e(wa_display()) ?></small></span>
          <span class="ch-way__go"><?= icon('arrow-up-right') ?></span>
        </a>
        <?php if ($email !== ''): ?>
          <a class="ch-way" href="mailto:<?= e($email) ?>" data-reveal style="--d:1">
            <span class="ch-way__ic"><?= icon('mail') ?></span>
            <span class="ch-way__t"><b>Email</b><small><?= e($email) ?></small></span>
          </a>
        <?php endif; ?>
        <?php if ($addr !== ''): ?>
          <a class="ch-way" href="#office" data-reveal style="--d:2">
            <span class="ch-way__ic"><?= icon('map-pin') ?></span>
            <span class="ch-way__t"><b>Visit our office</b><small><?= e($addr) ?><?= $hours !== '' ? ' · ' . e($hours) : '' ?></small></span>
          </a>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($main !== ''): ?>
      <div class="ic<?= $small !== '' ? ' ic--duo' : '' ?>">
        <span class="ic__back" aria-hidden="true"></span>
        <span class="ic__dots" aria-hidden="true"></span>
        <svg class="ic__ring" viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="56" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 7" stroke-linecap="round"/></svg>
        <figure class="ic__main" data-reveal="zoom"><?= $main ?></figure>
        <?php if ($small !== ''): ?><figure class="ic__small" data-reveal="up" style="--d:2"><?= $small ?></figure><?php endif; ?>
        <?php if ($bTop !== ''): ?><p class="ic__badge ic__badge--top" data-reveal style="--d:3"><span class="ic__bi ic__bi--wa"><?= brand_icon('whatsapp') ?></span><?= e($bTop) ?></p><?php endif; ?>
        <?php if ($bBot !== ''): ?><p class="ic__badge ic__badge--bottom" data-reveal style="--d:4"><span class="ic__bi ic__bi--red"><?= icon('plane-takeoff') ?></span><?= e($bBot) ?></p><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
