<?php
use App\Core\Session;

$this->layout('admin/auth/layout', ['pageTitle' => 'Sign in']);
$error = Session::get('_login_error');
Session::forget('_login_error');
?>
<h1 class="auth__title">Welcome back</h1>
<p class="auth__lead">Sign in to manage the Abroadigo website.</p>

<?php if ($error): ?>
  <div class="alert alert--danger" role="alert"><?= icon('circle-alert') ?><div><?= e($error) ?></div></div>
<?php endif; ?>

<form method="post" action="<?= e(admin_url('login')) ?>" class="auth__form" data-loading-form novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label class="field__label" for="email">Email</label>
    <div class="input-icon">
      <?= icon('mail') ?>
      <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus<?= $error ? ' aria-invalid="true"' : '' ?>>
    </div>
  </div>
  <div class="field">
    <div class="field__labelrow">
      <label class="field__label" for="password">Password</label>
      <a class="field__aside" href="<?= e(admin_url('forgot-password')) ?>">Forgot password?</a>
    </div>
    <div class="input-icon input-icon--toggle">
      <?= icon('lock') ?>
      <input class="input" type="password" id="password" name="password" autocomplete="current-password" required<?= $error ? ' aria-invalid="true"' : '' ?>>
      <button type="button" class="input-icon__toggle" data-toggle-password aria-label="Show password" aria-pressed="false"><?= icon('eye') ?></button>
    </div>
  </div>
  <label class="check">
    <input type="checkbox" name="remember" value="1"<?= old('remember') ? ' checked' : '' ?>>
    <span class="check__box" aria-hidden="true"><?= icon('check') ?></span>
    <span>Keep me signed in for 30 days</span>
  </label>
  <button class="btn btn--primary btn--lg btn--block" type="submit" data-loading-text="Signing in…">Sign in<?= icon('arrow-right') ?></button>
</form>
<p class="auth__note"><?= icon('shield-check') ?>Protected: 5 wrong passwords lock sign-in for 15 minutes.</p>
