<?php
use App\Services\SiteData;

$this->layout('site/layout', ['title' => 'Style guide', 'noindex' => true, 'description' => 'Abroadigo design system: colours, type and components.']);
$colors = [
    ['--navy-900', '#06264A', 'Footer'], ['--navy-800', '#093561', 'Brand navy'], ['--navy-600', '#1A5FA8', 'Links'], ['--navy-100', '#E8F0FA', 'Tints'],
    ['--red-600', '#DC0D1D', 'Brand red · CTA'], ['--red-700', '#B30A17', 'Red hover'], ['--red-50', '#FDECEE', 'Badges'], ['--wa-green', '#25D366', 'WhatsApp only'],
    ['--ink-900', '#0F172A', 'Body text'], ['--ink-600', '#475569', 'Secondary'], ['--line', '#E5EAF1', 'Borders'], ['--bg-soft', '#F6F8FB', 'Soft sections'],
];
$steps = [
    ['message-circle', 'Free counselling', 'Talk to us about your results, goals and budget.'],
    ['list-checks', 'Shortlist options', 'Get universities and programmes that fit you.'],
    ['file-check', 'Apply with support', 'We guide your documents until the offer letter.'],
];
?>
<section class="page-hero">
  <?= $this->partial('site/partials/flight', ['class' => 'page-hero__path', 'vb' => '0 0 720 300', 'd' => 'M20 260 C 180 200, 260 280, 400 170 S 620 40, 700 30', 'from' => [20, 260], 'to' => [700, 30], 'dur' => 12]) ?>
  <div class="container">
    <?= $this->partial('site/partials/breadcrumb', ['crumbs' => [['Home', '/'], ['Style guide', null]]]) ?>
    <p class="eyebrow"><span class="eyebrow__num">00</span> Design system</p>
    <h1>Abroadigo style guide</h1>
    <p class="lead">Every colour, type size and component used on the public website — in one place. Built once, reused everywhere.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow" data-reveal><span class="eyebrow__num">01</span> Colours</p>
      <h2 data-reveal style="--d:1">Taken from the logo</h2>
      <span class="bar" data-reveal></span>
      <p>About 80% white and soft grey, 15% navy, and at most 5% red — red is for the main action only.</p>
    </div>
    <div class="sg-swatches">
      <?php foreach ($colors as $i => [$token, $hex, $use]): ?>
        <div class="sg-swatch" data-reveal style="--d:<?= $i % 4 ?>">
          <span style="background:<?= e($hex) ?>"></span>
          <b><?= e($token) ?></b><code><?= e($hex) ?></code><small><?= e($use) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--soft section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="eyebrow__num">02</span> Typography</p>
      <h2>Plus Jakarta Sans + Inter</h2><span class="bar" data-reveal></span>
    </div>
    <div class="sg-type">
      <p class="display">Your next chapter starts here.</p>
      <h1>Page title — Study in Malaysia</h1>
      <h2>Section title — Choose your path</h2>
      <h3>Card title — Visa guidance</h3>
      <p class="lead">Lead paragraph. Explore your study options, plan your move and feel supported in Malaysia — from application to your first days on campus.</p>
      <p>Body text. Our counsellors explain each step in plain language, help you prepare documents and stay in touch on WhatsApp until you are settled. Lines never run longer than about seventy characters.</p>
      <p class="muted" style="font-size:var(--fs-small)">Small / meta text — Updated 7 Dec 2026</p>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="eyebrow__num">03</span> Buttons</p>
      <h2>Clear actions</h2><span class="bar" data-reveal></span>
      <p>Hover the red buttons on a desktop — they gently pull towards your cursor.</p>
    </div>
    <div class="stack">
      <div class="btn-row">
        <a class="btn btn-primary btn--lg" href="#" data-magnetic>Free Consultation <?= icon('arrow-right', 'icon btn__arrow') ?></a>
        <?= wa_button('Chat on WhatsApp', null, 'btn--lg') ?>
        <a class="btn btn-secondary btn--lg" href="#">View universities</a>
      </div>
      <div class="btn-row">
        <a class="btn btn-primary" href="#" data-magnetic>Primary</a>
        <a class="btn btn-secondary" href="#">Secondary</a>
        <a class="btn btn-navy" href="#">Navy</a>
        <a class="btn btn-ghost" href="#">Ghost</a>
        <?= wa_button('WhatsApp') ?>
      </div>
      <div class="btn-row">
        <a class="btn btn-primary btn--sm" href="#">Small</a>
        <a class="btn btn-secondary btn--sm" href="#">Small</a>
        <?= wa_button('Small', null, 'btn--sm') ?>
        <a class="link-arrow" href="#">Text link with arrow <?= icon('arrow-right') ?></a>
      </div>
    </div>
  </div>
</section>

<section class="section section--soft section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="eyebrow__num">04</span> Chips &amp; badges</p>
      <h2>Small labels</h2><span class="bar" data-reveal></span>
    </div>
    <ul class="chips" style="margin-bottom:16px">
      <?php foreach ($levels as $l): ?><li><a class="chip" href="/study-levels/<?= e($l['slug']) ?>"><?= icon($l['icon'] ?: 'graduation-cap') ?><?= e($l['name']) ?></a></li><?php endforeach; ?>
    </ul>
    <ul class="chips">
      <li><span class="chip chip--outline">Kuala Lumpur</span></li>
      <li><span class="badge badge--new">New</span></li>
      <li><span class="badge badge--important">Important</span></li>
      <li><span class="badge badge--info">Info</span></li>
      <li><span class="badge badge--ok">Open</span></li>
    </ul>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="eyebrow__num">05</span> Cards</p>
      <h2>Features, steps and services</h2><span class="bar" data-reveal></span>
    </div>
    <div class="grid grid--3" style="margin-bottom:24px">
      <?php foreach (array_slice($services, 0, 3) as $i => $s): ?>
        <article class="card card--hover card-feature" data-reveal style="--d:<?= $i ?>">
          <span class="icon-circle"><?= icon($s['icon'] ?: 'check') ?></span>
          <h3><a class="card__link" href="/services/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a></h3>
          <p><?= e($s['summary']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="grid grid--3">
      <?php foreach ($steps as $i => [$ic, $t, $txt]): ?>
        <article class="card card--hover card-step" data-reveal style="--d:<?= $i ?>">
          <span class="card-step__num"><?= sprintf('%02d', $i + 1) ?></span>
          <span class="icon-circle icon-circle--red"><?= icon($ic) ?></span>
          <h3><?= e($t) ?></h3>
          <p><?= e($txt) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--soft section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="eyebrow__num">06</span> University, blog &amp; notice cards</p>
      <h2>Content cards</h2><span class="bar" data-reveal></span>
      <p>Cover photos arrive with the image pipeline (Phase 3). Until then a branded placeholder is shown.</p>
    </div>
    <div class="grid grid--3" style="margin-bottom:24px">
      <?php foreach (array_slice($unis, 0, 3) as $i => $u): ?>
        <article class="card card--hover card-uni" data-reveal style="--d:<?= $i ?>">
          <div class="card__media">
            <div class="card-uni__ph"><svg viewBox="0 0 200 100" aria-hidden="true"><path d="M10 80 C 60 50, 90 90, 130 50 S 180 20, 195 15" fill="none" stroke="#1A5FA8" stroke-width="1.5" stroke-dasharray="2 6" stroke-linecap="round"/><circle cx="195" cy="15" r="3" fill="#DC0D1D"/></svg></div>
            <span class="card-uni__badge monogram"><?= e(SiteData::monogram($u)) ?></span>
          </div>
          <div class="card__body">
            <h3 class="card__title"><a class="card__link" href="/universities/<?= e($u['slug']) ?>"><?= e($u['name']) ?></a></h3>
            <p class="card-uni__city"><?= icon('map-pin', 'icon icon--sm') ?>Malaysia</p>
            <ul class="chips"><li><span class="chip">Foundation</span></li><li><span class="chip">Bachelor's</span></li></ul>
            <span class="link-arrow">View university <?= icon('arrow-right') ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="grid grid--2">
      <article class="card card--hover card-post">
        <div class="card__media"><div class="skeleton skeleton--media" style="position:absolute;inset:0;border-radius:0"></div></div>
        <div class="card__body">
          <span class="chip">Guides</span>
          <p class="card__meta"><?= icon('calendar', 'icon icon--sm') ?>7 Dec 2026 · 5 min read</p>
          <h3 class="card__title clamp-2"><a class="card__link" href="#">[Example] What to pack for your first month in Malaysia</a></h3>
          <p class="card__text clamp-3">Example card layout. Real posts are written in Admin → Blog. The excerpt is limited to three lines so every card keeps the same height in the grid.</p>
        </div>
      </article>
      <div class="stack">
        <article class="card card--hover card-notice">
          <span class="card-notice__pin" title="Pinned"><?= icon('pin') ?></span>
          <span class="date-block"><b>07</b><span>Dec</span></span>
          <div>
            <div class="card-notice__top"><span class="badge badge--new">New</span></div>
            <h3><a class="card__link" href="#">[Example] Office closed on a public holiday</a></h3>
            <p>Example notice. Real notices are published in Admin → Notices.</p>
          </div>
        </article>
        <article class="card card--hover card-notice">
          <span class="date-block"><b>02</b><span>Dec</span></span>
          <div>
            <div class="card-notice__top"><span class="badge badge--important">Important</span></div>
            <h3><a class="card__link" href="#">[Example] Document checklist updated</a></h3>
            <p>Example notice with the “Important” badge.</p>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="eyebrow__num">07</span> Facts &amp; logo marquee</p>
      <h2>Only real numbers</h2><span class="bar" data-reveal></span>
    </div>
    <div class="grid grid--4" style="margin-bottom:48px">
      <div class="stat"><div class="stat__num"><?= count($unis) ?></div><div class="stat__label">Universities to explore</div></div>
      <div class="stat"><div class="stat__num">11</div><div class="stat__label">Clear steps from first chat to campus</div></div>
      <div class="stat"><div class="stat__num"><?= count($levels) ?></div><div class="stat__label">Study levels</div></div>
      <div class="stat"><div class="stat__num">1</div><div class="stat__label">WhatsApp number for everything</div></div>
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

<section class="section section--soft section--tight">
  <div class="container">
    <div class="grid grid--2" style="align-items:start;gap:48px">
      <div>
        <p class="eyebrow"><span class="eyebrow__num">08</span> Form fields</p>
        <h2>Floating labels</h2><span class="bar" data-reveal></span>
        <form class="form-grid form-grid--2" action="#" novalidate>
          <div class="ff"><input class="ff__input" id="sg-name" placeholder=" " autocomplete="name"><label class="ff__label" for="sg-name">Full name <span class="ff__req">*</span></label></div>
          <div class="ff ff--error"><input class="ff__input" id="sg-wa" placeholder=" " inputmode="tel" aria-invalid="true" aria-describedby="sg-wa-err"><label class="ff__label" for="sg-wa">WhatsApp number <span class="ff__req">*</span></label><p class="ff__error" id="sg-wa-err"><?= icon('circle-alert', 'icon icon--sm') ?>Please enter your WhatsApp number.</p></div>
          <div class="ff span-2"><select class="ff__input" id="sg-level"><?php foreach ($levels as $l): ?><option><?= e($l['name']) ?></option><?php endforeach; ?></select><label class="ff__label" for="sg-level">Study level</label></div>
          <div class="ff span-2"><textarea class="ff__input" id="sg-msg" placeholder=" "></textarea><label class="ff__label" for="sg-msg">Your message</label><p class="ff__help">Optional — tell us your results and goals.</p></div>
          <label class="check span-2"><input type="checkbox"> I agree to be contacted on WhatsApp about my study plans.</label>
          <div class="span-2"><button class="btn btn-primary btn--lg" type="button" data-magnetic>Send request <?= icon('send', 'icon btn__arrow') ?></button></div>
        </form>
      </div>
      <div>
        <p class="eyebrow"><span class="eyebrow__num">09</span> Accordion</p>
        <h2>FAQ style</h2><span class="bar" data-reveal></span>
        <div class="accordion">
          <details open><summary>Is the first consultation free?<span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body">Yes. Talk to a counsellor on WhatsApp or book a free consultation from the website.</div></details>
          <details><summary>Do you call students on the phone?<span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body">We use WhatsApp only, so you always have a written record of what we discussed.</div></details>
          <details><summary>Where is your office?<span class="accordion__chev"><?= icon('plus', 'icon icon--sm') ?></span></summary><div class="accordion__body"><?= e((string) setting('contact.address', '')) ?></div></details>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="grid grid--2" style="gap:48px;align-items:start">
      <div>
        <p class="eyebrow"><span class="eyebrow__num">10</span> Tabs</p>
        <h2>University page tabs</h2><span class="bar" data-reveal></span>
        <div data-tabs>
          <div class="tabs__list" role="tablist" aria-label="Example tabs">
            <?php foreach (['Overview', 'Programmes', 'Entry', 'Campus life'] as $i => $t): ?>
              <button class="tabs__tab" role="tab" id="sg-tab-<?= $i ?>" aria-controls="sg-panel-<?= $i ?>" aria-selected="<?= $i ? 'false' : 'true' ?>" tabindex="<?= $i ? '-1' : '0' ?>"><?= e($t) ?></button>
            <?php endforeach; ?>
          </div>
          <?php foreach (['Overview', 'Programmes', 'Entry', 'Campus life'] as $i => $t): ?>
            <div class="tabs__panel" role="tabpanel" id="sg-panel-<?= $i ?>" aria-labelledby="sg-tab-<?= $i ?>" tabindex="0"<?= $i ? ' hidden' : '' ?>><p class="muted"><?= e($t) ?> content goes here. Use the arrow keys to move between tabs.</p></div>
          <?php endforeach; ?>
        </div>
        <ul class="pagination" aria-label="Pagination"><li><a href="#" aria-label="Previous"><?= icon('chevron-left', 'icon icon--sm') ?></a></li><li><a href="#">1</a></li><li><span aria-current="page">2</span></li><li><a href="#">3</a></li><li><a href="#" aria-label="Next"><?= icon('chevron-right', 'icon icon--sm') ?></a></li></ul>
      </div>
      <div>
        <p class="eyebrow"><span class="eyebrow__num">11</span> Feedback</p>
        <h2>Empty, loading, dialog</h2><span class="bar" data-reveal></span>
        <div class="empty" style="margin-bottom:24px">
          <span class="icon-circle"><?= icon('megaphone') ?></span>
          <h3>No notices right now</h3>
          <p>New announcements from our office will appear here.</p>
          <?= wa_button('Ask us on WhatsApp', null, 'btn--sm') ?>
        </div>
        <div class="card" style="margin-bottom:24px"><div class="skeleton skeleton--media"></div><div class="card__body"><div class="skeleton skeleton--title"></div><div class="skeleton skeleton--text"></div><div class="skeleton skeleton--text" style="width:80%"></div></div></div>
        <button class="btn btn-secondary" type="button" data-dialog="sg-dialog">Open a dialog</button>
        <dialog class="modal" id="sg-dialog" aria-labelledby="sg-dialog-title">
          <div class="modal__head"><h2 id="sg-dialog-title">Talk to a counsellor</h2><form method="dialog"><button class="modal__close" aria-label="Close"><?= icon('x') ?></button></form></div>
          <div class="modal__body"><p class="muted">Dialogs use the native &lt;dialog&gt; element: focus is kept inside and Esc closes it.</p><?= wa_button() ?></div>
        </dialog>
        <div class="toast-stack" style="position:static;transform:none;margin-top:24px;width:auto"><div class="toast" role="status"><?= icon('circle-check') ?>Thanks! We'll reply on WhatsApp soon.</div></div>
      </div>
    </div>
  </div>
</section>

<section class="section section--soft section--tight">
  <div class="container">
    <div class="grid grid--2" style="align-items:center;gap:48px">
      <div>
        <p class="eyebrow"><span class="eyebrow__num">12</span> Motifs</p>
        <h2>Flight path &amp; floating chip</h2><span class="bar" data-reveal></span>
        <p class="muted">A thin dashed route with a small red plane — the swoosh from the logo. On desktop the cursor is a graduation cap that leaves the same dashed red trail, turns into a ring with an arrow over links, and swings its tassel when you click.</p>
      </div>
      <div class="media-frame sg-route" data-reveal="zoom">
        <div class="media-frame__img sg-route__art">
          <?= $this->partial('site/partials/flight', ['vb' => '0 0 600 380', 'd' => 'M70 300 C 180 220, 260 330, 340 220 S 470 80, 530 90', 'from' => [70, 300], 'to' => [530, 90], 'dur' => 9, 'class' => 'sg-route__svg']) ?>
        </div>
        <span class="float-chip sg-route__chip1"><span class="icon-circle"><?= icon('map-pin') ?></span><span>Khulna<small>Bangladesh</small></span></span>
        <span class="float-chip sg-route__chip2"><span class="icon-circle icon-circle--red"><?= icon('plane-landing') ?></span><span>Kuala Lumpur<small>Malaysia</small></span></span>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($demo)): ?>
<section class="section section--tight">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="eyebrow__num">13</span> Responsive images</p>
      <h2>AVIF, WebP and a blurred placeholder</h2><span class="bar" data-reveal></span>
      <p>Served from the media library. Phones get their own crop; the blurred preview shows instantly and the real image fades in. The focal point keeps faces in view.</p>
    </div>
    <div class="media-frame sg-pic"><?= media_picture((int) $demo['id'], $demo['crop'] ?: 'free', ['sizes' => '(max-width: 1279px) 100vw, 1240px']) ?></div>
  </div>
</section>
<?php endif; ?>
