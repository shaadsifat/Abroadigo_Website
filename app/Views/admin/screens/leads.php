<?php
/** Leads list (PLAN 10.9). Vars: $rows, $status, $q, $counts, $statuses, $page, $pages, $total */
$this->layout('admin/layout', [
    'title' => 'Leads',
    'description' => 'Every consultation request from the website. Newest first. Open one to reply on WhatsApp, add notes and set the status.',
    'active' => 'leads',
    'crumbs' => [['Leads', null]],
]);
$base = admin_url('leads');
$qs = static fn (array $p) => ($p = array_filter($p, static fn ($v) => $v !== '' && $v !== null && $v !== 1)) ? '?' . http_build_query($p) : '';
$all = array_sum(array_map('intval', $counts)) - (int) ($counts['spam'] ?? 0);
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--secondary" href="<?= e($base . '/export.csv' . $qs(['status' => $status, 'q' => $q])) ?>"><?= icon('download') ?><span class="hide-sm">Export CSV</span></a>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>Each time a visitor sends the consultation form, a lead appears here and an email goes to the office address (Settings → Email).</p>
  <h3>Working a lead</h3>
  <p>Open it, tap <b>Reply on WhatsApp</b>, then add a short note. Adding the first note moves a <b>New</b> lead to <b>Contacted</b>.</p>
  <h3>Spam</h3>
  <p>Set obvious junk to <b>Spam</b>. Spam is hidden from the list unless you pick the Spam filter.</p>
  <h3>Export</h3>
  <p><b>Export CSV</b> downloads the leads you are looking at (current filter and search) for Excel or Google Sheets.</p>
<?php $this->stop(); ?>

<section class="card card--flush">
  <div class="toolbar">
    <nav class="segtabs" aria-label="Filter by status">
      <a class="segtabs__a<?= $status === '' ? ' is-on' : '' ?>" href="<?= e($base . $qs(['q' => $q])) ?>">All <span><?= $all ?></span></a>
      <?php foreach ($statuses as $sv => [$sl]): if (empty($counts[$sv]) && $sv !== 'new') { continue; } ?>
        <a class="segtabs__a<?= $status === $sv ? ' is-on' : '' ?>" href="<?= e($base . $qs(['status' => $sv, 'q' => $q])) ?>"><?= e($sl) ?> <span><?= (int) ($counts[$sv] ?? 0) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form class="toolbar__form" method="get" action="<?= e($base) ?>">
      <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <label class="toolbar__search">
        <?= icon('search') ?><span class="sr-only">Search leads</span>
        <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email or WhatsApp…" autocomplete="off">
      </label>
    </form>
  </div>

  <?php if (!$rows): ?>
    <div class="empty">
      <div class="empty__art"><span class="empty__icon"><?= icon('inbox') ?></span></div>
      <h2 class="empty__title"><?= $q !== '' || $status !== '' ? 'No leads match' : 'No leads yet' ?></h2>
      <p class="empty__text">Consultation requests from the website will appear here as soon as visitors send the form.</p>
    </div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">Student</th><th scope="col">Interested in</th><th scope="col">Status</th><th scope="col" class="hide-sm">Received</th><th scope="col"><span class="sr-only">Reply</span></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): [$sl, $sc] = $statuses[$r['status']] ?? [$r['status'], 'pill--grey']; $open = $base . '/' . $r['id']; ?>
          <tr>
            <td data-label="Student">
              <a class="post-row" href="<?= e($open) ?>">
                <span class="post-row__thumb post-row__thumb--sm"><?= icon($r['status'] === 'new' ? 'bell' : 'user') ?></span>
                <span class="post-row__text"><b><?= e($r['full_name']) ?></b><small class="mono"><?= e($r['whatsapp_e164']) ?><?= $r['email'] ? ' · ' . e($r['email']) : '' ?></small></span>
              </a>
            </td>
            <td data-label="Interested in"><?= e(implode(' · ', array_filter([$r['level_name'] ?: ($r['level_id'] ? '' : 'Not sure yet'), $r['field_name'], $r['uni_name']]))) ?></td>
            <td data-label="Status"><span class="pill <?= $sc ?>"><?= e($sl) ?></span></td>
            <td data-label="Received" class="hide-sm"><time datetime="<?= e(date('c', strtotime($r['created_at']))) ?>"><?= e(date('j M Y, H:i', strtotime($r['created_at']))) ?></time></td>
            <td><a class="btn btn--ghost btn--sm" href="<?= e($open) ?>">Open<?= icon('chevron-right') ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="toolbar" aria-label="Pages">
      <span class="muted"><?= $total ?> leads · page <?= $page ?> of <?= $pages ?></span>
      <span>
        <?php if ($page > 1): ?><a class="btn btn--ghost btn--sm" href="<?= e($base . $qs(['status' => $status, 'q' => $q, 'page' => $page - 1])) ?>"><?= icon('chevron-left') ?>Newer</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn--ghost btn--sm" href="<?= e($base . $qs(['status' => $status, 'q' => $q, 'page' => $page + 1])) ?>">Older<?= icon('chevron-right') ?></a><?php endif; ?>
      </span>
    </nav>
  <?php endif; ?>
  <?php endif; ?>
</section>
