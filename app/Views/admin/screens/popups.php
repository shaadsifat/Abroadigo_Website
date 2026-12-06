<?php
$this->layout('admin/layout', [
    'title'       => 'Popups',
    'description' => 'A square image with one link, shown over the site — for intakes, events and offers.',
    'active'      => 'popups',
    'crumbs'      => [['Popups', null]],
]);
$stateLabel = ['live' => ['Showing', 'green'], 'scheduled' => ['Scheduled', 'blue'], 'ended' => ['Ended', 'grey'], 'off' => ['Off', 'grey']];
$modeLabel = ['all' => 'All pages', 'home' => 'Home only', 'include' => 'Selected pages', 'exclude' => 'All except selected'];
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--primary" href="<?= e(admin_url('popups/new')) ?>"><?= icon('plus') ?>New popup</a>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>Only <b>one popup</b> shows per page view. When several are on, the highest <b>priority</b> wins.</p>
  <h3>Never annoying</h3>
  <p>Popups never show on <?= e(implode(', ', array_map(static fn ($s) => '/' . $s, $excluded))) ?>. On phones they wait at least 5 seconds (Google penalises popups that cover a page straight away).</p>
  <h3>Fast pages</h3>
  <p>The popup image is downloaded only just before it appears, so it never slows the page down.</p>
<?php $this->stop(); ?>

<section class="card card--flush">
  <?php if (!$popups): ?>
    <div class="empty">
      <span class="empty__icon"><?= icon('sparkle') ?></span>
      <h3>No popups yet</h3>
      <p>Create one for your next intake or event. It stays off until you switch it on.</p>
      <a class="btn btn--primary" href="<?= e(admin_url('popups/new')) ?>" style="margin-top:16px"><?= icon('plus') ?>New popup</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th scope="col">Popup</th><th scope="col">Active</th><th scope="col" class="hide-sm">Dates</th><th scope="col" class="hide-sm">Shows on</th><th scope="col" class="num">Seen</th><th scope="col" class="num">Clicks</th><th scope="col" class="num">CTR</th></tr></thead>
        <tbody>
          <?php foreach ($popups as $p): [$lbl, $tone] = $stateLabel[$p['state']]; ?>
            <tr>
              <td data-label="Popup">
                <a class="pop-name" href="<?= e(admin_url('popups/' . $p['id'])) ?>">
                  <span class="pop-thumb"><?php if ($p['thumb']): ?><img src="<?= e($p['thumb']) ?>" alt="" loading="lazy"><?php else: ?><?= icon('image') ?><?php endif; ?></span>
                  <span><?= e($p['name']) ?><small>Priority <?= (int) $p['priority'] ?> · <span class="pill pill--<?= $tone ?>" style="height:20px;font-size:11px"><?= e($lbl) ?></span></small></span>
                </a>
              </td>
              <td data-label="Active">
                <label class="switch"><input type="checkbox" data-pop-toggle="<?= (int) $p['id'] ?>"<?= $p['is_active'] ? ' checked' : '' ?> aria-label="Show “<?= e($p['name']) ?>” on the site"><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span></label>
              </td>
              <td data-label="Dates" class="hide-sm"><?php if (!$p['starts_at'] && !$p['ends_at']): ?><span class="muted">Always</span><?php else: ?><?= $p['starts_at'] ? e(date('j M Y, H:i', strtotime($p['starts_at']))) : 'Now' ?> → <?= $p['ends_at'] ? e(date('j M Y, H:i', strtotime($p['ends_at']))) : 'no end' ?><?php endif; ?></td>
              <td data-label="Shows on" class="hide-sm"><?= e($modeLabel[$p['target_mode']] ?? 'All pages') ?><?= in_array($p['target_mode'], ['include', 'exclude'], true) ? ' (' . count(json_decode((string) $p['target_pages'], true) ?: []) . ')' : '' ?></td>
              <td data-label="Seen" class="num"><?= number_format((int) $p['impressions']) ?></td>
              <td data-label="Clicks" class="num"><?= number_format((int) $p['clicks']) ?></td>
              <td data-label="CTR" class="num"><?= $p['ctr'] === null ? '—' : e(number_format($p['ctr'], 1)) . '%' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php $this->start('scripts'); ?>
<script src="<?= e(asset('admin/js/popups-admin.js')) ?>"></script>
<?php $this->stop(); ?>
