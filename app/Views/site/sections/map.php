<?php
/** Office & map: address card (Settings → Contact) beside a click-to-load Google map (nothing loads from Google until the click). */
$addr = (string) setting('contact.address', '');
$hours = (string) setting('contact.hours', '');
$email = (string) setting('contact.email', '');
$open = (string) setting('contact.maps_url', '') ?: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($addr);
$embed = 'https://www.google.com/maps?q=' . rawurlencode($addr) . '&output=embed';
$photo = media_picture(isset($d['image']) ? (int) $d['image'] : null, 'gallery_4x3', ['class' => 'office__img', 'loading' => 'lazy', 'sizes' => '(max-width: 899px) 92vw, 440px']);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'office-sec']) ?>
  <div class="container" id="office">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <div class="office">
      <div class="office__card" data-reveal>
        <?php if ($photo !== ''): ?><div class="office__photo"><?= $photo ?></div><?php endif; ?>
        <ul class="office__list" role="list">
          <?php if ($addr !== ''): ?><li><span class="office__ic"><?= icon('map-pin') ?></span><div><b>Address</b><p><?= e($addr) ?></p></div></li><?php endif; ?>
          <?php if ($hours !== ''): ?><li><span class="office__ic"><?= icon('clock') ?></span><div><b>Office hours</b><p><?= e($hours) ?></p></div></li><?php endif; ?>
          <li><span class="office__ic office__ic--wa"><?= brand_icon('whatsapp') ?></span><div><b>WhatsApp</b><p><a href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener" data-wa data-wa-source="office"><?= e(wa_display()) ?></a></p></div></li>
          <?php if ($email !== ''): ?><li><span class="office__ic"><?= icon('mail') ?></span><div><b>Email</b><p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p></div></li><?php endif; ?>
        </ul>
        <?php if ($social = \App\Services\SiteData::social()): ?>
          <div class="office__social"><b>Follow us</b><div class="social"><?php foreach ($social as $s): ?><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener me" aria-label="Abroadigo on <?= e($s['label']) ?>"><?= brand_icon($s['key']) ?></a><?php endforeach; ?></div></div>
        <?php endif; ?>
        <a class="btn btn-primary office__btn" href="<?= e($open) ?>" target="_blank" rel="noopener"><?= icon('map') ?>Get directions</a>
      </div>
      <div class="map-facade office__map" data-map="<?= e($embed) ?>" data-map-title="Map of the Abroadigo office" data-js="<?= e(asset('js/map.js')) ?>" data-reveal="zoom">
        <svg class="map-facade__art" viewBox="0 0 640 420" aria-hidden="true" preserveAspectRatio="xMidYMid slice">
          <rect width="640" height="420" fill="#EEF3F9"/>
          <path d="M0 300 C 140 250, 200 360, 330 290 S 540 160, 640 200" fill="none" stroke="#D5DEEA" stroke-width="18"/>
          <path d="M110 0 L 170 420 M 450 0 L 400 420 M 0 110 L 640 70 M 0 360 L 640 330" stroke="#fff" stroke-width="12"/>
          <path d="M70 380 C 210 250, 330 330, 420 190" fill="none" stroke="#1A5FA8" stroke-width="2.5" stroke-dasharray="3 9" stroke-linecap="round"/>
          <circle cx="420" cy="190" r="26" fill="#DC0D1D" fill-opacity=".12"/><path d="M420 206 C 410 194 404 187 404 178 a16 16 0 0 1 32 0 C 436 187 430 194 420 206 Z" fill="#DC0D1D"/><circle cx="420" cy="178" r="6" fill="#fff"/>
        </svg>
        <div class="map-facade__ui">
          <button class="btn btn-secondary" type="button" data-map-load><?= icon('map') ?>Show map</button>
          <a class="link-arrow" href="<?= e($open) ?>" target="_blank" rel="noopener">Open in Google Maps <?= icon('arrow-up-right') ?></a>
        </div>
        <p class="map-facade__note">The map loads from Google only when you tap “Show map”.</p>
      </div>
    </div>
  </div>
</section>
