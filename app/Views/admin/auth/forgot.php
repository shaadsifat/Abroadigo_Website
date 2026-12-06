<?php
use App\Core\Session;

$this->layout('admin/auth/layout', ['pageTitle' => 'Forgot password']);
$sent = Session::get('_reset_sent');
Session::forget('_reset_sent');
?>
<?php if ($sent): ?>
  <div class="auth__success">
    <span class="auth__success-icon" aria-hidden="true">
      <svg viewBox="0 0 52 52" width="52" height="52"><circle cx="26" cy="26" r="24" fill="none" stroke="#16A34A" stroke-width="3" class="draw-circle"/><path d="M15 27 l7 7 l15 -16" fill="none" stroke="#16A34A" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" class="draw-check"/></svg>
    </span>
    <h1 class="auth__title">Check your inbox</h1>
    <p class="auth__lead">If <strong><?= e($sent) ?></strong> belongs to an admin account, a reset link is on its way. It works for 30 minutes.</p>
    <a class="btn btn--secondary btn--block" href="<?= e(admin_url('login')) ?>"><?= icon('arrow-left') ?>Back to sign in</a>
  </div>
<?php else: ?>
  <h1 class="auth__title">Reset your password</h1>
  <p class="auth__lead">Enter your admin email and we will send you a link to choose a new password.</p>
  <form method="post" action="<?= e(admin_url('forgot-password')) ?>" class="auth__form" data-loading-form novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="email">Email</label>
      <div class="input-icon">
        <?= icon('mail') ?>
        <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus>
      </div>
    </div>
    <button class="btn btn--primary btn--lg btn--block" type="submit" data-loading-text="Sending…">Send reset link<?= icon('send') ?></button>
  </form>
  <p class="auth__alt"><a href="<?= e(admin_url('login')) ?>"><?= icon('arrow-left') ?>Back to sign in</a></p>
<?php endif; ?>
