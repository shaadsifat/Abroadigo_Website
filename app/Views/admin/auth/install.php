<?php
$this->layout('admin/auth/layout', ['pageTitle' => 'Install']);
$min = (int) config('auth.min_password', 10);
?>
<h1 class="auth__title">Install Abroadigo</h1>
<p class="auth__lead">We check your server, set up the database and create your super admin account.</p>

<ul class="req-list">
  <?php foreach ($requirements as $r): ?>
    <li class="<?= $r['ok'] ? 'is-ok' : (!empty($r['optional']) ? 'is-warn' : 'is-bad') ?>">
      <?= icon($r['ok'] ? 'check' : (!empty($r['optional']) ? 'triangle-alert' : 'x')) ?>
      <span><?= e($r['label']) ?></span>
      <?php if (isset($r['value'])): ?><small><?= e($r['value']) ?></small><?php endif; ?>
    </li>
  <?php endforeach; ?>
</ul>

<?php if ($dbError): ?>
  <div class="alert alert--danger" role="alert"><?= icon('circle-alert') ?><div><strong>Database connection failed.</strong> Check DB_HOST, DB_USER and DB_PASS in <code>.env</code>.<br><small><?= e($dbError) ?></small></div></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <div class="alert alert--danger" role="alert"><?= icon('circle-alert') ?><div><?= e($error) ?></div></div>
<?php endif; ?>

<?php if ($canInstall): ?>
  <form method="post" action="/install" class="auth__form" data-loading-form novalidate>
    <?= csrf_field() ?>
    <?php if (!$hasAdmin): ?>
      <div class="field">
        <label class="field__label" for="name">Your name</label>
        <input class="input" type="text" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" required>
      </div>
      <div class="field">
        <label class="field__label" for="email">Email</label>
        <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required>
      </div>
      <div class="field">
        <label class="field__label" for="password">Password</label>
        <div class="input-icon input-icon--toggle">
          <?= icon('lock') ?>
          <input class="input" type="password" id="password" name="password" minlength="<?= $min ?>" autocomplete="new-password" required data-strength>
          <button type="button" class="input-icon__toggle" data-toggle-password aria-label="Show password" aria-pressed="false"><?= icon('eye') ?></button>
        </div>
        <div class="strength" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        <p class="field__help" data-strength-text>At least <?= $min ?> characters.</p>
      </div>
    <?php else: ?>
      <p class="auth__lead">An admin account already exists. Finish to lock the installer.</p>
    <?php endif; ?>
    <button class="btn btn--primary btn--lg btn--block" type="submit" data-loading-text="Installing…">Install<?= icon('arrow-right') ?></button>
  </form>
<?php endif; ?>
