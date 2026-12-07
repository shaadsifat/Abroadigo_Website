<?php
/** SEO Tools (PLAN 10.12). Vars: $redirects, $missing, $tab, $prefill */
$this->layout('admin/layout', [
    'title' => 'SEO Tools',
    'description' => 'Send old addresses to new pages, and see which addresses visitors tried that do not exist.',
    'active' => 'seo',
    'crumbs' => [['SEO Tools', null]],
]);
$base = admin_url('seo');
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="/sitemap.xml" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">Sitemap</span></a>
  <a class="btn btn--ghost" href="/robots.txt" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">robots.txt</span></a>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>The <b>sitemap</b> and <b>robots.txt</b> are built automatically from your live content. Submit <code>/sitemap.xml</code> once in Google Search Console after launch.</p>
  <h3>Redirects</h3>
  <p>Use a redirect when a page moves or is removed, so old links and Google results still land somewhere useful. Use <b>301</b> (permanent) almost always.</p>
  <h3>Not found</h3>
  <p>Addresses visitors tried that do not exist, most visited first. Click <b>Redirect</b> to send one to the right page.</p>
<?php $this->stop(); ?>

<section class="card card--flush">
  <div class="toolbar">
    <nav class="segtabs" aria-label="SEO tools">
      <a class="segtabs__a<?= $tab === 'redirects' ? ' is-on' : '' ?>" href="<?= e($base) ?>">Redirects <span><?= count($redirects) ?></span></a>
      <a class="segtabs__a<?= $tab === 'missing' ? ' is-on' : '' ?>" href="<?= e($base . '?tab=missing') ?>">Not found <span><?= count($missing) ?></span></a>
    </nav>
  </div>

  <?php if ($tab === 'redirects'): ?>
    <form class="seo-add" method="post" action="<?= e($base . '/redirects') ?>">
      <?= csrf_field() ?>
      <label><span>Old address</span><input class="input mono" name="from_path" value="<?= e($prefill) ?>" placeholder="/old-page" required maxlength="255"></label>
      <label><span>New address</span><input class="input mono" name="to_url" placeholder="/new-page or https://…" required maxlength="255"></label>
      <label><span>Type</span><select class="input" name="code"><option value="301">301 Permanent</option><option value="302">302 Temporary</option></select></label>
      <button class="btn btn--primary" type="submit"><?= icon('plus') ?>Add redirect</button>
    </form>
    <?php if (!$redirects): ?>
      <div class="empty"><div class="empty__art"><span class="empty__icon"><?= icon('route') ?></span></div><h2 class="empty__title">No redirects yet</h2></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th scope="col">Old address</th><th scope="col">Goes to</th><th scope="col">Type</th><th scope="col" class="hide-sm">Used</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>
            <?php foreach ($redirects as $r): ?>
              <tr<?= $r['is_active'] ? '' : ' class="is-muted"' ?>>
                <td data-label="Old address" class="mono"><?= e($r['from_path']) ?></td>
                <td data-label="Goes to" class="mono"><?= e($r['to_url']) ?></td>
                <td data-label="Type"><span class="pill <?= $r['is_active'] ? 'pill--green' : 'pill--grey' ?>"><?= (int) $r['code'] ?><?= $r['is_active'] ? '' : ' · off' ?></span></td>
                <td data-label="Used" class="hide-sm"><?= (int) $r['hits'] ?> time<?= (int) $r['hits'] === 1 ? '' : 's' ?></td>
                <td class="seo-act">
                  <form method="post" action="<?= e($base . '/redirects/' . $r['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= $r['is_active'] ? 'Turn off' : 'Turn on' ?></button></form>
                  <form method="post" action="<?= e($base . '/redirects/' . $r['id'] . '/delete') ?>" data-confirm="Remove this redirect? Old links to <?= e($r['from_path']) ?> will show the not found page."><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" aria-label="Remove"><?= icon('trash-2') ?></button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <?php if (!$missing): ?>
      <div class="empty"><div class="empty__art"><span class="empty__icon"><?= icon('circle-check') ?></span></div><h2 class="empty__title">Nothing missing</h2><p class="empty__text">Addresses visitors try that do not exist will show here.</p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th scope="col">Address tried</th><th scope="col">Visits</th><th scope="col" class="hide-sm">Last seen</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>
            <?php foreach ($missing as $m): ?>
              <tr>
                <td data-label="Address" class="mono"><?= e($m['path']) ?><?php if ($m['referrer']): ?><small class="muted" style="display:block">from <?= e($m['referrer']) ?></small><?php endif; ?></td>
                <td data-label="Visits"><?= (int) $m['hits'] ?></td>
                <td data-label="Last seen" class="hide-sm"><?= e(date('j M Y, H:i', strtotime($m['last_seen']))) ?></td>
                <td class="seo-act">
                  <a class="btn btn--secondary btn--sm" href="<?= e($base . '?from=' . rawurlencode($m['path'])) ?>"><?= icon('route') ?>Redirect</a>
                  <form method="post" action="<?= e($base . '/missing/forget') ?>"><?= csrf_field() ?><input type="hidden" name="path" value="<?= e($m['path']) ?>"><button class="btn btn--ghost btn--sm" type="submit" aria-label="Ignore"><?= icon('x') ?></button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <form class="toolbar" method="post" action="<?= e($base . '/missing/forget') ?>" data-confirm="Clear the whole not found list?"><?= csrf_field() ?><input type="hidden" name="path" value="*"><span class="muted">Showing the 100 most visited.</span><button class="btn btn--ghost btn--sm" type="submit">Clear list</button></form>
    <?php endif; ?>
  <?php endif; ?>
</section>
