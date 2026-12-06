<?php
/** S2 Welcome intro (holds the page H1) + quick inquiry card (PLAN 6.2 S2, 8.2). */
use App\Services\FormToken;
use App\Services\LeadService;
use App\Services\Sections;
use App\Services\SiteData;

$btns = implode('', array_map(static fn ($b) => Sections::button($b['button'] ?? null), $d['buttons'] ?? []));
$points = array_values(array_filter($d['points'] ?? [], static fn ($p) => ($p['text'] ?? '') !== ''));
$eb = (string) $d['eyebrow'];
?>
<?= $this->partial('site/sections/_open', ['extra' => 'home-intro']) ?>
  <?= $this->partial('site/partials/flight', ['class' => 'home-intro__path', 'vb' => '0 0 1200 520', 'd' => 'M-20 470 C 220 380, 330 520, 560 330 S 900 90, 1220 60', 'from' => [-20, 470], 'to' => [1220, 60], 'dur' => 16]) ?>
  <div class="container home-intro__grid">
    <div class="home-intro__copy">
      <?php if ($eb !== ''): ?><p class="eyebrow home-intro__eyebrow"><?= icon('plane-takeoff', 'icon icon--sm') ?><?= e($eb) ?></p><?php endif; ?>
      <h1 class="home-intro__title"><?= e($d['title']) ?></h1>
      <?php if ($d['lead'] !== ''): ?><p class="lead home-intro__lead"><?= e($d['lead']) ?></p><?php endif; ?>
      <?php if ($btns !== ''): ?><div class="btn-row home-intro__btns"><?= $btns ?></div><?php endif; ?>
      <?php if ($points): ?>
        <ul class="trust">
          <?php foreach ($points as $i => $p): ?><li data-reveal style="--d:<?= $i ?>"><span class="trust__icon"><?= icon('check') ?></span><?= e($p['text']) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <?php if (!empty($d['show_form'])): $fid = 'qi' . (int) ($index ?? 0); ?>
      <div class="qi card" id="inquiry" data-reveal="zoom">
        <div class="qi__head">
          <span class="icon-circle icon-circle--red"><?= icon('graduation-cap') ?></span>
          <div><h2 class="qi__title">Get free guidance</h2><p class="qi__sub">A counsellor replies on WhatsApp.</p></div>
        </div>
        <form class="qi__form form-grid" action="/inquiry" method="post" novalidate data-js="<?= e(asset('js/forms.js')) ?>">
          <input type="hidden" name="form_type" value="quick">
          <input type="hidden" name="_ts" value="<?= e(FormToken::make()) ?>">
          <input type="hidden" name="source_url" value="">
          <input type="hidden" name="utm" value="">
          <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="ff" data-field="full_name">
            <input class="ff__input" id="<?= $fid ?>-name" name="full_name" placeholder=" " autocomplete="name" required minlength="2" maxlength="80">
            <label class="ff__label" for="<?= $fid ?>-name">Full name <span class="ff__req">*</span></label>
          </div>
          <div class="ff ff--tel" data-field="whatsapp">
            <select class="ff__cc" name="wa_cc" aria-label="Country code">
              <?php foreach (LeadService::COUNTRIES as $code => [$iso, $country]): ?><option value="<?= e((string) $code) ?>" title="<?= e($country) ?>" aria-label="<?= e($country) ?> +<?= e((string) $code) ?>"<?= $code === 880 ? ' selected' : '' ?>>+<?= e((string) $code) ?> <?= e($iso) ?></option><?php endforeach; ?>
            </select>
            <input class="ff__input" id="<?= $fid ?>-wa" name="whatsapp" type="tel" inputmode="tel" placeholder=" " autocomplete="tel-national" required maxlength="20">
            <label class="ff__label" for="<?= $fid ?>-wa">WhatsApp number <span class="ff__req">*</span></label>
          </div>
          <div class="ff" data-field="level_id">
            <select class="ff__input" id="<?= $fid ?>-level" name="level_id" required>
              <option value="">Choose a level</option>
              <?php foreach (SiteData::levels() as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?>
              <option value="unsure">Not sure yet</option>
            </select>
            <label class="ff__label" for="<?= $fid ?>-level">Study level <span class="ff__req">*</span></label>
          </div>
          <p class="qi__status" role="alert" data-form-status hidden></p>
          <button class="btn btn-primary btn--lg qi__btn" type="submit" data-magnetic><span class="btn__label">Get Free Guidance</span><?= icon('arrow-right', 'icon btn__arrow') ?></button>
          <p class="qi__note"><?= icon('lock', 'icon icon--xs') ?><span>By sending, you agree to be contacted on WhatsApp about your study plans. <a href="/privacy-policy">Privacy Policy</a></span></p>
        </form>
        <div class="qi__done" data-form-done hidden tabindex="-1">
          <span class="qi__tick"><?= icon('check') ?></span>
          <h2 class="qi__title">Thank you<span data-done-name></span>!</h2>
          <p>We have your details. A counsellor will message you on WhatsApp soon — or start the chat now.</p>
          <a class="btn btn-whatsapp btn--lg" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-done-wa><span class="wa-dot"><?= brand_icon('whatsapp') ?></span>Continue on WhatsApp</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
