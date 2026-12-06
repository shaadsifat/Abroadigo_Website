<?php
$this->layout('admin/auth/layout', ['pageTitle' => 'Choose a new password']);
$min = (int) config('auth.min_password', 10);
?>
<?php if (!$valid): ?>
  <h1 class="auth__title">This link has expired</h1>
  <p class="auth__lead">Reset links work for 30 minutes and only once. Request a new one and use it straight away.</p>
  <a class="btn btn--primary btn--block" href="<?= e(admin_url('forgot-password')) ?>">Request a new link</a>
<?php else: ?>
  <h1 class="auth__title">Choose a new password</h1>
  <p class="auth__lead">Use at least <?= $min ?> characters. A short sentence is easy to remember and hard to guess.</p>
  <form method="post" action="<?= e(admin_url('reset-password/' . $token)) ?>" class="auth__form" data-loading-form novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="password">New password</label>
      <div class="input-icon input-icon--toggle">
        <?= icon('lock') ?>
        <input class="input" type="password" id="password" name="password" autocomplete="new-password" minlength="<?= $min ?>" required autofocus data-strength>
        <button type="button" class="input-icon__toggle" data-toggle-password aria-label="Show password" aria-pressed="false"><?= icon('eye') ?></button>
      </div>
      <div class="strength" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
      <p class="field__help" data-strength-text>At least <?= $min ?> characters.</p>
    </div>
    <div class="field">
      <label class="field__label" for="password_confirm">Repeat new password</label>
      <div class="input-icon">
        <?= icon('lock') ?>
        <input class="input" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
      </div>
    </div>
    <button class="btn btn--primary btn--lg btn--block" type="submit" data-loading-text="Saving…">Save new password</button>
  </form>
<?php endif; ?>
