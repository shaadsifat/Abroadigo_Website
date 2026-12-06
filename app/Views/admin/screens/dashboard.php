<?php
$first = explode(' ', (string) ($user['name'] ?? ''))[0];
$hour = (int) date('G');
$greeting = $hour >= 5 && $hour < 12 ? 'Good morning' : ($hour >= 12 && $hour < 17 ? 'Good afternoon' : 'Good evening');
$this->layout('admin/layout', [
    'title'       => "$greeting, $first",
    'description' => 'Here is what is happening on abroadigo.com today.',
    'active'      => 'dashboard',
]);
$currentPhase = 1;
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--secondary" href="/" target="_blank" rel="noopener"><?= icon('external-link') ?>View site</a>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>The dashboard is your daily overview.</p>
  <h3>What you see here</h3>
  <ul>
    <li><strong>Leads</strong> — consultation requests from the website (today, last 7 and 30 days). Leads arrive once the forms go live.</li>
    <li><strong>Content</strong> — how many universities, notices and blog posts are live.</li>
    <li><strong>Warnings</strong> — things that need attention, such as server settings or missing information.</li>
    <li><strong>Recent activity</strong> — who changed what, and when.</li>
  </ul>
  <h3>Shortcuts</h3>
  <ul>
    <li><kbd>Ctrl</kbd> + <kbd>K</kbd> — jump to any screen</li>
    <li><kbd>Ctrl</kbd> + <kbd>S</kbd> — save the form you are editing</li>
    <li><kbd>Esc</kbd> — close drawers and menus</li>
  </ul>
<?php $this->stop(); ?>

<?php if ($warnings): ?>
  <div class="alert-stack">
    <?php foreach ($warnings as $w): ?>
      <div class="alert alert--<?= $w['level'] === 'warn' ? 'warning' : 'danger' ?>">
        <?= icon($w['level'] === 'warn' ? 'triangle-alert' : 'circle-alert') ?>
        <div><strong><?= e($w['label']) ?></strong> — <?= e($w['text']) ?></div>
        <a class="alert__link" href="<?= e(admin_url('system')) ?>">Details<?= icon('arrow-right') ?></a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<section class="stat-grid" aria-label="Leads summary">
  <article class="stat">
    <div class="stat__icon stat__icon--red"><?= icon('inbox') ?></div>
    <p class="stat__label">New leads</p>
    <p class="stat__value"><?= $leads['fresh'] ?? 0 ?></p>
    <p class="stat__meta">waiting for a reply</p>
  </article>
  <article class="stat">
    <div class="stat__icon"><?= icon('calendar') ?></div>
    <p class="stat__label">Today</p>
    <p class="stat__value"><?= $leads['today'] ?? 0 ?></p>
    <p class="stat__meta">consultation requests</p>
  </article>
  <article class="stat">
    <div class="stat__icon"><?= icon('activity') ?></div>
    <p class="stat__label">Last 7 days</p>
    <p class="stat__value"><?= $leads['week'] ?? 0 ?></p>
    <p class="stat__meta">consultation requests</p>
  </article>
  <article class="stat">
    <div class="stat__icon"><?= icon('gauge') ?></div>
    <p class="stat__label">Last 30 days</p>
    <p class="stat__value"><?= $leads['month'] ?? 0 ?></p>
    <p class="stat__meta">consultation requests</p>
  </article>
</section>

<div class="grid-2-1">
  <section class="card">
    <header class="card__head">
      <div>
        <h2 class="card__title">Latest leads</h2>
        <p class="card__sub">The newest consultation requests, with a one-tap WhatsApp reply.</p>
      </div>
    </header>
    <div class="empty">
      <div class="empty__art" aria-hidden="true">
        <svg viewBox="0 0 160 110" width="160" height="110">
          <path d="M8 92 C 46 30, 98 104, 150 22" fill="none" stroke="#C9D8EC" stroke-width="2" stroke-dasharray="5 6" stroke-linecap="round"/>
          <g transform="translate(138 18) rotate(-35)"><path d="M0 0 L16 5 L0 10 L3 5 Z" fill="#DC0D1D"/></g>
          <rect x="44" y="40" width="72" height="50" rx="10" fill="#fff" stroke="#E5EAF1" stroke-width="2"/>
          <path d="M44 52 L80 72 L116 52" fill="none" stroke="#1A5FA8" stroke-width="2" stroke-linejoin="round"/>
        </svg>
      </div>
      <h3>No leads yet</h3>
      <p>Requests from the consultation forms will appear here. The forms go live in Phase 9.</p>
    </div>
  </section>

  <section class="card">
    <header class="card__head">
      <div>
        <h2 class="card__title">Live content</h2>
        <p class="card__sub">Published right now.</p>
      </div>
    </header>
    <ul class="kv-list">
      <li><span class="kv-list__icon"><?= icon('building-2') ?></span><span>Universities</span><strong><?= $counts['universities'] ?></strong></li>
      <li><span class="kv-list__icon"><?= icon('megaphone') ?></span><span>Active notices</span><strong><?= $counts['notices'] ?></strong></li>
      <li><span class="kv-list__icon"><?= icon('newspaper') ?></span><span>Blog posts</span><strong><?= $counts['posts'] ?></strong></li>
      <li><span class="kv-list__icon"><?= icon('image') ?></span><span>Images in library</span><strong><?= $counts['media'] ?></strong></li>
    </ul>
  </section>
</div>

<div class="grid-2-1">
  <section class="card">
    <header class="card__head">
      <div>
        <h2 class="card__title">Recent activity</h2>
        <p class="card__sub">Sign-ins and changes by your team.</p>
      </div>
      <?php if (\App\Core\Auth::hasRole('super_admin')): ?>
        <a class="link-arrow" href="<?= e(admin_url('activity')) ?>">View all<?= icon('arrow-right') ?></a>
      <?php endif; ?>
    </header>
    <?php if ($activity): ?>
      <ol class="timeline">
        <?php foreach ($activity as $a): ?>
          <li class="timeline__item">
            <span class="timeline__dot timeline__dot--<?= e(in_array($a['action'], ['login', 'logout'], true) ? 'auth' : 'edit') ?>"></span>
            <div>
              <p><strong><?= e($a['name'] ?? 'System') ?></strong> <?= e(lcfirst((string) ($a['summary'] ?? $a['action']))) ?></p>
              <time datetime="<?= e(date('c', strtotime($a['created_at']))) ?>"><?= e(time_ago($a['created_at'])) ?></time>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?>
      <p class="muted">Nothing yet.</p>
    <?php endif; ?>
  </section>

  <section class="card card--soft">
    <header class="card__head">
      <div>
        <h2 class="card__title">Build progress</h2>
        <p class="card__sub">Phase <?= $currentPhase ?> of <?= count($build) ?> — screens marked “Soon” unlock as we go.</p>
      </div>
    </header>
    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="<?= count($build) ?>" aria-valuenow="<?= $currentPhase ?>" aria-label="Build progress">
      <span style="--p: <?= round($currentPhase / count($build) * 100, 1) ?>%"></span>
    </div>
    <ol class="phase-list">
      <?php foreach ($build as $n => $label): ?>
        <li class="<?= $n < $currentPhase ? 'is-done' : ($n === $currentPhase ? 'is-current' : '') ?>">
          <span class="phase-list__n"><?= $n < $currentPhase ? icon('check') : str_pad((string) $n, 2, '0', STR_PAD_LEFT) ?></span>
          <?= e($label) ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>
