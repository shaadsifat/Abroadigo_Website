<?php
$this->layout('admin/layout', [
    'title'       => 'Activity log',
    'description' => 'Every sign-in and change, with who did it and when.',
    'active'      => 'activity',
    'crumbs'      => [['Activity log', null]],
]);
$actionIcon = static fn (string $a): string => match (true) {
    in_array($a, ['login', 'logout'], true)        => 'key-round',
    str_starts_with($a, 'password')                => 'lock',
    $a === 'create'                                => 'plus',
    $a === 'delete'                                => 'trash-2',
    $a === 'cache_clear'                           => 'refresh-cw',
    default                                        => 'pencil',
};
$qs = static fn (array $extra) => '?' . http_build_query(array_filter(array_merge(['q' => $q, 'action' => $action, 'per' => $per === 25 ? null : $per], $extra)));
?>
<?php $this->start('help'); ?>
  <p>The activity log keeps a record of sign-ins, settings changes and content edits. It helps you see who changed what if something looks different on the website.</p>
  <p>Use the search box to find a name or a change, and the filter to show one kind of action.</p>
<?php $this->stop(); ?>

<section class="card card--flush">
  <form class="toolbar" method="get" action="<?= e(admin_url('activity')) ?>" role="search">
    <label class="toolbar__search">
      <?= icon('search') ?>
      <span class="sr-only">Search activity</span>
      <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or change…">
    </label>
    <div class="select toolbar__select">
      <label class="sr-only" for="f-action">Action</label>
      <select class="input" id="f-action" name="action" data-autosubmit>
        <option value="">All actions</option>
        <?php foreach ($actions as $a): ?>
          <option value="<?= e($a) ?>"<?= $a === $action ? ' selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $a))) ?></option>
        <?php endforeach; ?>
      </select>
      <?= icon('chevrons-up-down', 'icon select__icon') ?>
    </div>
    <button class="btn btn--secondary" type="submit"><?= icon('filter') ?>Filter</button>
    <?php if ($q !== '' || $action !== ''): ?><a class="btn btn--ghost" href="<?= e(admin_url('activity')) ?>">Clear</a><?php endif; ?>
  </form>

  <?php if ($rows): ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">Details</th><th scope="col" class="hide-sm">IP</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td data-label="When"><time datetime="<?= e(date('c', strtotime($r['created_at']))) ?>" title="<?= e(date('j M Y, H:i', strtotime($r['created_at']))) ?>"><?= e(time_ago($r['created_at'])) ?></time></td>
              <td data-label="Who">
                <span class="who"><span class="adm-avatar adm-avatar--sm" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) ($r['name'] ?? 'S'), 0, 1))) ?></span><?= e($r['name'] ?? 'System') ?></span>
              </td>
              <td data-label="Action"><span class="pill pill--neutral"><?= icon($actionIcon($r['action'])) ?><?= e(ucfirst(str_replace('_', ' ', $r['action']))) ?></span></td>
              <td data-label="Details"><?= e($r['summary'] ?? '—') ?></td>
              <td data-label="IP" class="hide-sm mono"><?= e($r['ip'] ? (string) @inet_ntop($r['ip']) : '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <footer class="pager">
      <p class="pager__info">Showing <?= ($page - 1) * $per + 1 ?>–<?= min($total, $page * $per) ?> of <?= $total ?></p>
      <div class="pager__per">
        <span>Rows</span>
        <?php foreach ([25, 50, 100] as $n): ?>
          <a href="<?= e($qs(['per' => $n === 25 ? null : $n, 'page' => null])) ?>" class="<?= $per === $n ? 'is-active' : '' ?>"><?= $n ?></a>
        <?php endforeach; ?>
      </div>
      <nav class="pager__nav" aria-label="Pagination">
        <?php if ($page > 1): ?><a class="btn btn--ghost btn--sm" href="<?= e($qs(['page' => $page - 1])) ?>" rel="prev"><?= icon('chevron-left') ?>Previous</a><?php endif; ?>
        <span class="pager__count">Page <?= $page ?> of <?= $pages ?></span>
        <?php if ($page < $pages): ?><a class="btn btn--ghost btn--sm" href="<?= e($qs(['page' => $page + 1])) ?>" rel="next">Next<?= icon('chevron-right') ?></a><?php endif; ?>
      </nav>
    </footer>
  <?php else: ?>
    <div class="empty">
      <div class="empty__art" aria-hidden="true"><span class="empty__icon"><?= icon('activity') ?></span></div>
      <h3><?= $q !== '' || $action !== '' ? 'Nothing matches your filters' : 'No activity yet' ?></h3>
      <p><?= $q !== '' || $action !== '' ? 'Try a different word or clear the filters.' : 'Sign-ins and changes will be listed here.' ?></p>
    </div>
  <?php endif; ?>
</section>
