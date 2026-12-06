<?php
$this->layout('admin/layout', [
    'title'       => 'System health',
    'description' => 'Server checks for speed, images and email. Green means everything is fine.',
    'active'      => 'system',
    'crumbs'      => [['System health', null]],
]);
$problems = count(array_filter($checks, static fn ($c) => !$c['ok']));
?>
<?php $this->start('actions'); ?>
  <form method="post" action="<?= e(admin_url('system/clear-cache')) ?>">
    <?= csrf_field() ?>
    <button class="btn btn--secondary" type="submit" data-loading-text="Clearing…"><?= icon('refresh-cw') ?>Clear all cache</button>
  </form>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>This screen checks that the server can run the website well.</p>
  <h3>The important ones</h3>
  <ul>
    <li><strong>AVIF encoding</strong> — makes images up to 50% smaller than JPG. If it is missing, the site falls back to WebP and your hosting company can enable it.</li>
    <li><strong>OPcache</strong> — makes PHP much faster. Ask hosting to switch it on.</li>
    <li><strong>SMTP</strong> — without it, lead emails and password resets are only saved to a log file.</li>
  </ul>
  <h3>Clear all cache</h3>
  <p>Use this if a change you made does not show on the website. It is always safe.</p>
<?php $this->stop(); ?>

<div class="health-summary card <?= $problems ? 'health-summary--warn' : 'health-summary--ok' ?>">
  <span class="health-summary__icon"><?= icon($problems ? 'triangle-alert' : 'shield-check') ?></span>
  <div>
    <h2><?= $problems ? $problems . ($problems === 1 ? ' item needs' : ' items need') . ' attention' : 'Everything looks healthy' ?></h2>
    <p><?= $problems ? 'Each item below has a short note on how to fix it.' : 'The server is ready for fast AVIF images, secure sign-ins and quick pages.' ?></p>
  </div>
</div>

<section class="card card--flush">
  <ul class="checklist">
    <?php foreach ($checks as $c):
        $state = $c['ok'] ? 'ok' : (($c['level'] ?? 'error') === 'warn' ? 'warn' : 'bad'); ?>
      <li class="checklist__row checklist__row--<?= $state ?>">
        <span class="checklist__badge"><?= icon($state === 'ok' ? 'check' : ($state === 'warn' ? 'triangle-alert' : 'x')) ?></span>
        <div class="checklist__text">
          <strong><?= e($c['label']) ?></strong>
          <?php if (!$c['ok'] && !empty($c['hint'])): ?><span><?= e($c['hint']) ?></span><?php endif; ?>
        </div>
        <span class="checklist__value"><?= e($c['value']) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
