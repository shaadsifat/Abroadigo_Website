<?php
/** Minimal standalone layout for error/holding pages (no dependency on the database). */
$wa = wa_link((string) setting('whatsapp.msg_generic', "Hi Abroadigo, I'd like free guidance about studying in Malaysia."));
$waDisplay = (string) setting('contact.whatsapp_display', '+880 1345-992211');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#093561">
<title><?= e($pageTitle ?? 'Abroadigo Education') ?></title>
<link rel="icon" href="/assets/brand/favicon.ico" sizes="any">
<link rel="icon" href="/assets/brand/favicon-32.png" type="image/png" sizes="32x32">
<link rel="preload" href="/assets/fonts/PlusJakartaSans-800.woff2" as="font" type="font/woff2" crossorigin>
<style>
@font-face{font-family:"Plus Jakarta Sans";src:url(/assets/fonts/PlusJakartaSans-800.woff2) format("woff2");font-weight:800;font-display:swap}
@font-face{font-family:Inter;src:url(/assets/fonts/Inter-400.woff2) format("woff2");font-weight:400;font-display:swap}
@font-face{font-family:Inter;src:url(/assets/fonts/Inter-600.woff2) format("woff2");font-weight:600;font-display:swap}
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%}
body{margin:0;min-height:100vh;display:flex;flex-direction:column;font:400 17px/1.7 Inter,Arial,sans-serif;color:#0F172A;background:#fff}
a{color:#1A5FA8}
.e-head{padding:20px clamp(20px,5vw,40px);border-bottom:1px solid #E5EAF1}
.e-head img{display:block;height:38px;width:auto}
.e-main{flex:1;display:grid;place-items:center;padding:48px 20px 64px;text-align:center}
.e-box{max-width:600px}
.e-art{width:min(320px,80vw);height:auto;margin:0 auto 8px;display:block}
.e-code{display:inline-block;font:700 13px/1 Inter,Arial,sans-serif;letter-spacing:.16em;text-transform:uppercase;color:#1A5FA8;background:#E8F0FA;padding:8px 12px;border-radius:999px;margin-bottom:16px}
h1{font:800 clamp(30px,5vw,46px)/1.1 "Plus Jakarta Sans",Arial,sans-serif;letter-spacing:-.02em;color:#093561;margin:0 0 16px;text-wrap:balance}
p{color:#475569;margin:0 auto 28px;max-width:52ch;text-wrap:pretty}
.e-actions{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
.btn{display:inline-flex;align-items:center;gap:10px;min-height:48px;padding:0 22px;border-radius:999px;font:600 16px/1 Inter,Arial,sans-serif;text-decoration:none;transition:transform .15s,background-color .15s}
.btn:active{transform:scale(.98)}
.btn-primary{background:#DC0D1D;color:#fff}.btn-primary:hover{background:#B30A17}
.btn-wa{background:#fff;color:#093561;border:1px solid #E5EAF1;box-shadow:0 1px 2px rgb(15 23 42/.06)}
.btn-wa span{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:#25D366;color:#063B1C}
.btn-wa:hover{border-color:#C9D8EC}
.e-links{margin-top:28px;font-size:15px;display:flex;gap:20px;justify-content:center;flex-wrap:wrap}
:focus-visible{outline:2px solid #1A5FA8;outline-offset:2px}
.e-foot{padding:20px;text-align:center;font-size:14px;color:#94A3B8;border-top:1px solid #E5EAF1}
.plane{transform-box:fill-box;transform-origin:center;animation:drift 6s ease-in-out infinite}
@keyframes drift{0%,100%{transform:translate(0,0) rotate(-8deg)}50%{transform:translate(6px,-8px) rotate(4deg)}}
@media (prefers-reduced-motion:reduce){.plane{animation:none}}
</style>
</head>
<body>
<header class="e-head"><a href="/" aria-label="Abroadigo Education home"><img src="/assets/brand/abroadigo-logo-horizontal.png" alt="Abroadigo Education" width="186" height="44"></a></header>
<main class="e-main"><div class="e-box"><?= $this->block('content') ?></div></main>
<footer class="e-foot">Message us on WhatsApp: <a href="<?= e($wa) ?>" rel="noopener"><?= e($waDisplay) ?></a></footer>
</body>
</html>
