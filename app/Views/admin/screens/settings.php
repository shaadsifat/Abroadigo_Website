<?php
$group = $groups[$active];
$this->layout('admin/layout', [
    'title'       => 'Settings',
    'description' => 'Site-wide details used on every page. Changes go live as soon as you save.',
    'active'      => 'settings',
    'crumbs'      => [['Settings', admin_url('settings')], [$group['label'], null]],
]);
$old = $_SESSION['_old'] ?? null;
?>
<?php $this->start('help'); ?>
  <p>Settings hold the details that appear across the whole website: your name, contact details, WhatsApp messages and more.</p>
  <h3>Good to know</h3>
  <ul>
    <li>Each field has an <strong>(i)</strong> icon. Hover or tap it to see the recommended length and why.</li>
    <li>The counter under a field turns <span class="dot dot--green"></span> green when the length is just right, <span class="dot dot--amber"></span> amber when it is getting long and <span class="dot dot--red"></span> red when it is too long.</li>
    <li>The WhatsApp number is always shown as text but opens WhatsApp — the site never shows a phone-call link.</li>
    <li>Values marked <strong>[DUMMY]</strong> in the plan (email, hours, map link) must be replaced before launch.</li>
  </ul>
  <p><kbd>Ctrl</kbd> + <kbd>S</kbd> saves this form.</p>
<?php $this->stop(); ?>

<div class="settings">
  <nav class="settings__nav" aria-label="Settings sections">
    <ul>
      <?php foreach ($groups as $key => $g): ?>
        <li><a href="<?= e(admin_url("settings/$key")) ?>" class="<?= $key === $active ? 'is-active' : '' ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= icon($g['icon']) ?><span><?= e($g['label']) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>

  <form class="card settings__form" method="post" action="<?= e(admin_url("settings/$active")) ?>" data-guard data-save-shortcut novalidate>
    <?= csrf_field() ?>
    <header class="card__head card__head--bordered">
      <div>
        <h2 class="card__title"><?= e($group['label']) ?></h2>
        <p class="card__sub"><?= e($group['intro']) ?></p>
      </div>
    </header>

    <div class="form-grid">
      <?php foreach ($group['fields'] as $field):
          $value = $old !== null && array_key_exists($field['key'], $old) ? $old[$field['key']] : ($values[$field['key']] ?? '');
          if ($field['type'] === 'links') {
              if (is_array($value)) { unset($value['__present']); }
              echo $this->partial('admin/partials/link-list', ['field' => $field, 'value' => is_array($value) ? $value : [], 'error' => $errors[$field['key']] ?? null]);
              continue;
          }
          echo $this->partial('admin/partials/field', [
              'field' => $field,
              'name'  => $field['key'],
              'value' => is_bool($value) ? $value : (string) $value,
              'rule'  => isset($field['rule']) ? ($rules[$field['rule']] ?? null) : null,
              'error' => $errors[$field['key']] ?? null,
          ]);
      endforeach; ?>
    </div>

    <footer class="savebar">
      <p class="savebar__hint" data-dirty-hint><?= icon('circle-check') ?>All changes saved</p>
      <button class="btn btn--primary" type="submit" data-loading-text="Saving…"><?= icon('save') ?>Save changes</button>
    </footer>
  </form>
</div>
<?php if (in_array('links', array_column($group['fields'], 'type'), true)): ?>
  <?php $this->start('scripts'); ?><script src="<?= e(asset('admin/js/link-list.js')) ?>"></script><?php $this->stop(); ?>
<?php endif; ?>
<?php if (in_array('image', array_column($group['fields'], 'type'), true)): ?>
  <?= $this->partial('admin/partials/media-modal') ?>
  <?php $this->start('head'); ?><link rel="stylesheet" href="/assets/admin/vendor/cropper.min.css"><?php $this->stop(); ?>
  <?php $this->start('scripts'); ?>
  <script src="/assets/admin/vendor/cropper.min.js"></script>
  <script src="<?= e(asset('admin/js/media.js')) ?>"></script>
  <?php $this->stop(); ?>
<?php endif; ?>
