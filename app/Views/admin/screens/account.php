<?php
/** My account. Vars: $me, $errors */
$this->layout('admin/layout', [
    'title' => 'My account',
    'description' => 'Your name, sign-in email and password.',
    'active' => 'account',
    'crumbs' => [['My account', null]],
]);
$err = static fn (string $k) => isset($errors[$k]) ? '<p class="field__error">' . icon('circle-alert') . e($errors[$k]) . '</p>' : '';
?>
<form class="card acct" method="post" action="<?= e(admin_url('account')) ?>" data-guard novalidate>
  <?= csrf_field() ?>
  <header class="card__head card__head--bordered"><div><h2 class="card__title">Your details</h2><p class="card__sub">Use a real email: password reset links are sent there.</p></div></header>
  <div class="acct__grid">
    <label class="acct__f<?= isset($errors['name']) ? ' has-error' : '' ?>"><span>Name</span><input class="input" name="name" value="<?= e($me['name']) ?>" maxlength="80" autocomplete="name" required><?= $err('name') ?></label>
    <label class="acct__f<?= isset($errors['email']) ? ' has-error' : '' ?>"><span>Email (used to sign in)</span><input class="input" type="email" name="email" value="<?= e($me['email']) ?>" autocomplete="email" required><?= $err('email') ?></label>
  </div>
  <header class="card__head card__head--bordered"><div><h2 class="card__title">Change password</h2><p class="card__sub">Leave both new password boxes empty to keep your current password. At least 10 characters.</p></div></header>
  <div class="acct__grid">
    <label class="acct__f<?= isset($errors['new_password']) ? ' has-error' : '' ?>"><span>New password</span><input class="input" type="password" name="new_password" autocomplete="new-password" minlength="10"><?= $err('new_password') ?></label>
    <label class="acct__f<?= isset($errors['confirm_password']) ? ' has-error' : '' ?>"><span>Repeat new password</span><input class="input" type="password" name="confirm_password" autocomplete="new-password"><?= $err('confirm_password') ?></label>
  </div>
  <div class="acct__grid acct__grid--confirm">
    <label class="acct__f<?= isset($errors['current_password']) ? ' has-error' : '' ?>"><span>Current password (required to save)</span><input class="input" type="password" name="current_password" autocomplete="current-password" required><?= $err('current_password') ?></label>
  </div>
  <footer class="savebar"><span></span><button class="btn btn--primary" type="submit"><?= icon('save') ?>Save changes</button></footer>
</form>
