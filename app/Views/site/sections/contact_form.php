<?php
/** Consultation form section (PLAN 8.1): left = what happens next + WhatsApp card, right = the full form.
 *  Posts to /inquiry as form_type=full; with JS it stays on the page and shows "Continue on WhatsApp". */
use App\Core\DB;
use App\Services\FormToken;
use App\Services\LeadService;
use App\Services\SiteData;

$steps = array_values(array_filter($d['steps'] ?? [], static fn ($s) => trim((string) ($s['title'] ?? '')) !== ''));
$intakes = array_values(array_filter(array_map(static fn ($r) => trim((string) ($r['label'] ?? '')), $d['intakes'] ?? [])));
$showUni = !array_key_exists('show_university', $d) || !empty($d['show_university']);
$unis = $showUni ? DB::all("SELECT id, slug, name FROM universities WHERE status = 'published' ORDER BY name") : [];
$fields = DB::all('SELECT id, name FROM study_fields WHERE is_visible = 1 ORDER BY sort_order');
$preUni = (string) ($_GET['university'] ?? '');
$fid = 'cf' . (int) ($index ?? 0);
$btnLabel = trim((string) ($d['button_label'] ?? '')) ?: 'Get Free Consultation';
$showWa = !array_key_exists('show_wa_card', $d) || !empty($d['show_wa_card']);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'cf-sec']) ?>
  <div class="container cf">
    <div class="cf__info">
      <?php if (($d['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><?= eyebrow_html($d['eyebrow']) ?></p><?php endif; ?>
      <?php if (($d['title'] ?? '') !== ''): ?><h2 class="cf__title"><?= e($d['title']) ?></h2><?php endif; ?>
      <?php if (($d['intro'] ?? '') !== ''): ?><p class="cf__intro"><?= e($d['intro']) ?></p><?php endif; ?>

      <?php if ($steps): ?>
        <?php if (($d['next_title'] ?? '') !== ''): ?><h3 class="cf__sub"><?= e($d['next_title']) ?></h3><?php endif; ?>
        <ol class="cf__steps" role="list">
          <?php foreach ($steps as $i => $s): ?>
            <li class="cf__step" data-reveal style="--d:<?= $i ?>">
              <span class="cf__n"><?= $i + 1 ?></span>
              <div><p class="cf__st"><?= e($s['title']) ?></p><?php if (($s['text'] ?? '') !== ''): ?><p class="cf__sx"><?= e($s['text']) ?></p><?php endif; ?></div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>

      <?php if ($showWa): ?>
        <div class="cf__wa" data-reveal style="--d:3">
          <span class="cf__wa-ic"><?= brand_icon('whatsapp') ?></span>
          <div class="cf__wa-txt">
            <p class="cf__wa-t"><?= e(($d['wa_title'] ?? '') ?: 'Prefer to chat now?') ?></p>
            <p class="cf__wa-s"><?= e(($d['wa_text'] ?? '') ?: 'Message us directly on WhatsApp.') ?> <b><?= e(wa_display()) ?></b></p>
          </div>
          <a class="btn btn-whatsapp cf__wa-btn" href="<?= e(wa_link(wa_msg())) ?>" target="_blank" rel="noopener">Chat now</a>
        </div>
      <?php endif; ?>
    </div>

    <div class="cf__card card" id="consultation" data-reveal="zoom">
      <div class="cf__head">
        <div>
          <h3 class="cf__ft"><?= e(($d['form_title'] ?? '') ?: 'Free consultation form') ?></h3>
          <?php if (($d['form_sub'] ?? '') !== ''): ?><p class="cf__fs"><?= e($d['form_sub']) ?></p><?php endif; ?>
        </div>
      </div>
      <form class="cf__form form-grid form-grid--2" action="/inquiry" method="post" novalidate data-js="<?= e(asset('js/forms.js')) ?>">
        <input type="hidden" name="form_type" value="full">
        <input type="hidden" name="_ts" value="<?= e(FormToken::make()) ?>">
        <input type="hidden" name="source_url" value="">
        <input type="hidden" name="utm" value="">
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="ff" data-field="full_name">
          <input class="ff__input" id="<?= $fid ?>-name" name="full_name" placeholder=" " autocomplete="name" required minlength="2" maxlength="80">
          <label class="ff__label" for="<?= $fid ?>-name">Full name <span class="ff__req">*</span></label>
        </div>
        <div class="ff" data-field="email">
          <input class="ff__input" id="<?= $fid ?>-email" name="email" type="email" placeholder=" " autocomplete="email" required maxlength="120">
          <label class="ff__label" for="<?= $fid ?>-email">Email <span class="ff__req">*</span></label>
        </div>
        <div class="ff ff--tel span-2" data-field="whatsapp">
          <span class="ff__ccw"><span class="ff__ccv" aria-hidden="true">+880</span><select class="ff__cc" name="wa_cc" aria-label="Country code">
            <?php foreach (LeadService::COUNTRIES as $code => [$iso, $country]): ?><option value="<?= e((string) $code) ?>"<?= (string) $code === '880' ? ' selected' : '' ?>><?= e($country) ?> (+<?= e((string) $code) ?>)</option><?php endforeach; ?>
          </select></span>
          <input class="ff__input" id="<?= $fid ?>-wa" name="whatsapp" type="tel" inputmode="tel" placeholder=" " autocomplete="tel-national" required maxlength="20">
          <label class="ff__label" for="<?= $fid ?>-wa">WhatsApp <span class="ff__req">*</span></label>
        </div>
        <div class="ff" data-field="level_id">
          <select class="ff__input" id="<?= $fid ?>-level" name="level_id" required>
            <option value="">Choose a level</option>
            <?php foreach (SiteData::levels() as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?>
            <option value="unsure">Not sure yet</option>
          </select>
          <label class="ff__label" for="<?= $fid ?>-level">Study level <span class="ff__req">*</span></label>
        </div>
        <div class="ff" data-field="field_id">
          <select class="ff__input" id="<?= $fid ?>-field" name="field_id">
            <option value="">Not sure yet</option>
            <?php foreach ($fields as $f): ?><option value="<?= (int) $f['id'] ?>"><?= e($f['name']) ?></option><?php endforeach; ?>
          </select>
          <label class="ff__label" for="<?= $fid ?>-field">Subject</label>
        </div>
        <?php if ($unis): ?>
          <div class="ff" data-field="university_id">
            <select class="ff__input" id="<?= $fid ?>-uni" name="university_id">
              <option value="">Not sure yet</option>
              <?php foreach ($unis as $u): ?><option value="<?= (int) $u['id'] ?>"<?= $preUni === $u['slug'] ? ' selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
            </select>
            <label class="ff__label" for="<?= $fid ?>-uni">University</label>
          </div>
        <?php endif; ?>
        <?php if ($intakes): ?>
          <div class="ff<?= $unis ? '' : ' span-2' ?>" data-field="intake">
            <select class="ff__input" id="<?= $fid ?>-intake" name="intake">
              <option value="">Not sure yet</option>
              <?php foreach ($intakes as $it): ?><option value="<?= e(mb_substr($it, 0, 30)) ?>"><?= e($it) ?></option><?php endforeach; ?>
            </select>
            <label class="ff__label" for="<?= $fid ?>-intake">Start time</label>
          </div>
        <?php endif; ?>
        <div class="ff span-2" data-field="message">
          <textarea class="ff__input cf__msg" id="<?= $fid ?>-msg" name="message" placeholder=" " maxlength="1000" rows="3" data-count="<?= $fid ?>-count"></textarea>
          <label class="ff__label" for="<?= $fid ?>-msg">Message (optional)</label>
          <p class="cf__count" id="<?= $fid ?>-count" aria-live="polite">0 / 1000</p>
        </div>
        <div class="span-2 cf__consent" data-field="consent">
          <label class="cf__check"><input type="checkbox" name="consent" value="1" required><span class="cf__box" aria-hidden="true"><?= icon('check') ?></span>
            <span>I agree to be contacted on WhatsApp. <a href="/privacy-policy">Privacy</a></span></label>
        </div>
        <p class="qi__status span-2" role="alert" data-form-status hidden></p>
        <button class="btn btn-primary btn--lg cf__btn span-2" type="submit" data-magnetic><span class="btn__label"><?= e($btnLabel) ?></span><?= icon('arrow-right', 'icon btn__arrow') ?></button>
        <?php if (($d['footnote'] ?? '') !== ''): ?><p class="qi__note span-2"><?= icon('lock', 'icon icon--xs') ?><span><?= e($d['footnote']) ?></span></p><?php endif; ?>
      </form>
      <div class="qi__done cf__done" data-form-done hidden tabindex="-1">
        <span class="qi__tick"><?= icon('check') ?></span>
        <h3 class="qi__title">Thank you<span data-done-name></span>!</h3>
        <p>We have your details. A counsellor will message you on WhatsApp soon. You can also start the chat now.</p>
        <a class="btn btn-whatsapp btn--lg" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-done-wa><span class="wa-dot"><?= brand_icon('whatsapp') ?></span>Continue on WhatsApp</a>
      </div>
    </div>
  </div>
</section>
