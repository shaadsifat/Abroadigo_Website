<?php
use App\Core\Session;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#F6F8FB">
<title><?= e($pageTitle ?? 'Sign in') ?> · Abroadigo Admin</title>
<link rel="icon" href="/assets/brand/favicon-32.png" sizes="32x32">
<link rel="preload" href="/assets/fonts/Inter-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/PlusJakartaSans-800.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('admin/css/admin.css')) ?>">
</head>
<body class="auth">
  <!-- Decorative flight path (logo motif) -->
  <svg class="auth__sky" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    <defs>
      <radialGradient id="auth-glow" cx="50%" cy="38%" r="60%">
        <stop offset="0" stop-color="#E8F0FA" stop-opacity=".9"/><stop offset="1" stop-color="#F6F8FB" stop-opacity="0"/>
      </radialGradient>
    </defs>
    <rect width="1440" height="900" fill="url(#auth-glow)"/>
    <path id="auth-route" class="auth__route" d="M-40 760 C 260 560, 420 820, 700 600 S 1100 260, 1480 140" fill="none"/>
    <path class="auth__route auth__route--faint" d="M-60 300 C 240 180, 520 380, 820 220 S 1240 80, 1500 40" fill="none"/>
    <g class="auth__plane"><path d="M0 -7 L26 0 L0 7 L5 0 Z" fill="#DC0D1D"/></g>
    <circle cx="200" cy="640" r="5" fill="#093561" opacity=".25"/>
    <circle cx="1220" cy="208" r="5" fill="#093561" opacity=".25"/>
  </svg>

  <main class="auth__wrap">
    <a class="auth__logo" href="/" aria-label="Abroadigo Education — visit website">
      <img src="/assets/brand/abroadigo-logo-stacked.png" alt="Abroadigo Education" width="168" height="114">
    </a>
    <div class="auth__card">
      <?= $this->block('content') ?>
    </div>
    <p class="auth__foot">© <?= date('Y') ?> Abroadigo Education · Admin panel</p>
  </main>

  <div class="adm-toasts" id="adm-toasts" aria-live="polite"></div>
  <script type="application/json" id="adm-flashes"><?= json_encode(Session::flashes(), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script src="/assets/admin/vendor/jquery-3.7.1.min.js"></script>
  <script src="<?= e(asset('admin/js/admin.js')) ?>"></script>
</body>
</html>
