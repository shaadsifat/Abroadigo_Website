<?php
use App\Core\Auth;

if (Auth::check()) {
    $this->layout('admin/layout', ['title' => $title, 'crumbs' => [[$title, null]]]);
}
?>
<?php if (Auth::check()): ?>
<section class="card soon">
  <span class="soon__code"><?= (int) $code ?></span>
  <h2><?= e($title) ?></h2>
  <p><?= e($text) ?></p>
  <a class="btn btn--secondary" href="<?= e(admin_url()) ?>"><?= icon('arrow-left') ?>Back to dashboard</a>
</section>
<?php else: ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($title) ?></title><link rel="stylesheet" href="<?= e(asset('admin/css/admin.css')) ?>"></head>
<body class="auth"><main class="auth__card"><h1 class="auth__title"><?= e($title) ?></h1><p class="auth__lead"><?= e($text) ?></p>
<a class="btn btn--primary btn--block" href="<?= e(admin_url('login')) ?>">Go to sign in</a></main></body></html>
<?php endif; ?>
