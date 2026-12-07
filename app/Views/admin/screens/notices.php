<?php
/** Notices list (PLAN 10.7). Vars: $rows, $def, $type, $q, $counts, $bar */
use App\Services\Blog;

$this->layout('admin/layout', [
    'title' => 'Notices',
    'description' => 'Short official announcements: intakes, deadlines, office hours and events. Pinned notices stay on top.',
    'active' => 'notices',
    'crumbs' => [['Notices', null]],
]);
$base = admin_url('notices');
$pills = [
    'published' => ['pill--green', 'circle-check', 'Published'],
    'scheduled' => ['pill--blue', 'clock', 'Scheduled'],
    'draft' => ['pill--grey', 'pencil', 'Draft'],
    'expired' => ['pill--amber', 'archive', 'Archived'],
];
$typePill = ['general' => 'pill--neutral', 'intake' => 'pill--info', 'deadline' => 'pill--red', 'event' => 'pill--blue', 'office' => 'pill--grey'];
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="/notices" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">View notices</span></a>
  <button class="btn btn--primary" type="button" data-dialog-open="notice-new"><?= icon('plus') ?>New notice</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>Notices are short and official. Guides and longer articles belong in the <b>Blog</b>.</p>
  <h3>Announcement bar</h3>
  <p>Switch <b>Bar</b> on for one notice to show it in a thin strip above the header on every page. Set an expiry date so it clears itself.</p>
  <h3>Expiry</h3>
  <p>After its expiry date a notice moves to <b>Archived</b> on the site automatically.</p>
  <h3>Events</h3>
  <p>Notices of type <b>Event</b> with a date also appear on the Events page.</p>
<?php $this->stop(); ?>

<?php if ($bar): ?>
  <div class="alert alert--info"><?= icon('megaphone') ?><div><b>In the announcement bar now:</b> <?= e(pt($bar['title'])) ?></div></div>
<?php endif; ?>

<section class="card card--flush">
  <div class="toolbar">
    <nav class="segtabs" aria-label="Filter by type">
      <a class="segtabs__a<?= $type === '' ? ' is-on' : '' ?>" href="<?= e($base . ($q !== '' ? '?q=' . urlencode($q) : '')) ?>">All <span><?= array_sum($counts) ?></span></a>
      <?php foreach (Blog::NOTICE_TYPES as $tv => $tl): ?>
        <a class="segtabs__a<?= $type === $tv ? ' is-on' : '' ?>" href="<?= e($base . '?type=' . $tv . ($q !== '' ? '&q=' . urlencode($q) : '')) ?>"><?= e($tl) ?> <span><?= (int) ($counts[$tv] ?? 0) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form class="toolbar__form" method="get" action="<?= e($base) ?>">
      <?php if ($type !== ''): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
      <label class="toolbar__search">
        <?= icon('search') ?><span class="sr-only">Search notices</span>
        <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search notices…" autocomplete="off">
      </label>
    </form>
  </div>

  <?php if (!$rows): ?>
    <div class="empty">
      <div class="empty__art"><span class="empty__icon"><?= icon('megaphone') ?></span></div>
      <h2 class="empty__title"><?= $q !== '' || $type !== '' ? 'No notices match' : 'No notices yet' ?></h2>
      <p class="empty__text">Post intake openings, deadlines, office closures and events here.</p>
    </div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table table--notices">
      <thead><tr><th scope="col">Notice</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col" class="hide-sm">Published</th><th scope="col" class="hide-sm">Expires</th><th scope="col">Bar</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): [$pc, $pi, $pl] = $pills[$r['state']]; $edit = $base . '/' . $r['id']; ?>
          <tr>
            <td data-label="Notice">
              <a class="post-row" href="<?= e($edit) ?>">
                <span class="post-row__thumb post-row__thumb--sm<?= $r['is_pinned'] ? ' is-pin' : '' ?>"><?= icon($r['is_pinned'] ? 'pin' : 'megaphone') ?></span>
                <span class="post-row__text"><b><?= e($r['title']) ?></b>
                  <small><?php if ($r['is_pinned']): ?><span class="tag-adm tag-adm--pin">Pinned</span><?php endif; ?><?php if ($r['is_important']): ?><span class="tag-adm tag-adm--red">Important</span><?php endif; ?><?php if ($r['attachment_file_id']): ?><span class="tag-adm"><?= icon('file-text', 'icon icon--xs') ?>File</span><?php endif; ?><?php if ($r['type'] === 'event' && $r['event_starts_at']): ?><span class="tag-adm"><?= icon('calendar', 'icon icon--xs') ?><?= e(date('j M, H:i', strtotime($r['event_starts_at']))) ?></span><?php endif; ?></small>
                </span>
              </a>
            </td>
            <td data-label="Type"><span class="pill <?= $typePill[$r['type']] ?>"><?= e(Blog::NOTICE_TYPES[$r['type']]) ?></span></td>
            <td data-label="Status"><span class="pill <?= $pc ?>"><?= icon($pi) ?><?= $pl ?></span></td>
            <td data-label="Published" class="hide-sm"><?= $r['published_at'] ? '<time datetime="' . e(date('c', strtotime($r['published_at']))) . '">' . e(date('j M Y', strtotime($r['published_at']))) . '</time>' : '<span class="muted">—</span>' ?></td>
            <td data-label="Expires" class="hide-sm"><?= $r['expires_at'] ? e(date('j M Y', strtotime($r['expires_at']))) : '<span class="muted">Never</span>' ?></td>
            <td data-label="Bar"><label class="switch switch--sm" title="Show in the announcement bar"><input type="checkbox" data-notice-bar="<?= e($base . '/' . $r['id'] . '/bar') ?>"<?= $r['show_in_bar'] ? ' checked' : '' ?> aria-label="Show “<?= e(pt($r['title'])) ?>” in the announcement bar"><span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span></label></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<dialog class="mdm mdm--sm" id="notice-new" aria-labelledby="notice-new-title">
  <form method="post" action="<?= e($base . '/new') ?>">
    <?= csrf_field() ?>
    <div class="mdm__head">
      <div><h2 id="notice-new-title">New notice</h2><p class="mdm__sub">It starts as a draft. Fill it in, then publish.</p></div>
      <button class="adm-iconbtn" type="button" data-dialog-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="mdm__pad form-grid">
      <?= $this->partial('admin/partials/field', ['field' => ['type' => 'text', 'label' => 'Title'], 'name' => 'name', 'value' => '', 'rule' => (require base_path('app/config/field_rules.php'))['notice_title'], 'error' => null]) ?>
    </div>
    <div class="mdm__foot">
      <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
      <button class="btn btn--primary" type="submit"><?= icon('plus') ?>Create draft</button>
    </div>
  </form>
</dialog>

<?php $this->start('scripts'); ?>
<script src="<?= e(asset('admin/js/entities-admin.js')) ?>"></script>
<?php $this->stop(); ?>
