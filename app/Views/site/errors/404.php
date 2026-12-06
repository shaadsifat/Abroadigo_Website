<?php
$this->layout('site/errors/layout', ['pageTitle' => 'Page not found · Abroadigo Education']);
$wa = wa_link((string) setting('whatsapp.msg_generic', "Hi Abroadigo, I'd like free guidance about studying in Malaysia."));
?>
<svg class="e-art" viewBox="0 0 320 180" aria-hidden="true" focusable="false">
  <path d="M20 150 C 90 150, 120 60, 190 80 S 260 170, 300 40" fill="none" stroke="#C9D8EC" stroke-width="2.5" stroke-dasharray="6 8" stroke-linecap="round"/>
  <path d="M190 80 C 215 70, 230 30, 262 26" fill="none" stroke="#DC0D1D" stroke-width="2.5" stroke-dasharray="3 7" stroke-linecap="round" opacity=".6"/>
  <g class="plane" transform="translate(262 18)">
    <path d="M0 8 L44 0 L18 24 L14 14 Z" fill="#fff" stroke="#093561" stroke-width="2.5" stroke-linejoin="round"/>
    <path d="M14 14 L44 0" stroke="#093561" stroke-width="2.5"/>
    <path d="M18 24 L20 16" stroke="#093561" stroke-width="2.5" stroke-linecap="round"/>
  </g>
  <circle cx="20" cy="150" r="7" fill="#093561"/>
  <text x="120" y="172" font-family="Inter,Arial" font-size="12" fill="#94A3B8" letter-spacing="2">OFF COURSE</text>
</svg>
<span class="e-code">Error 404</span>
<h1><?= e((string) setting('ui_strings.not_found_title', 'This page took a different flight.')) ?></h1>
<p><?= e((string) setting('ui_strings.not_found_text', 'The page you are looking for has moved or no longer exists.')) ?></p>
<div class="e-actions">
  <a class="btn btn-primary" href="/">Back to home</a>
  <a class="btn btn-wa" href="<?= e($wa) ?>" rel="noopener"><span><svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.04 21.5h-.01a9.5 9.5 0 0 1-4.84-1.33l-.35-.2-3.6.94.96-3.5-.23-.36a9.47 9.47 0 0 1-1.45-5.05c0-5.24 4.26-9.5 9.52-9.5a9.45 9.45 0 0 1 9.5 9.51c0 5.24-4.27 9.5-9.5 9.5M20.12 3.9A11.4 11.4 0 0 0 12.04.5C5.74.5.62 5.62.62 11.92c0 2.01.53 3.98 1.53 5.71L.5 23.5l6.02-1.58a11.4 11.4 0 0 0 5.51 1.4h.01c6.3 0 11.42-5.12 11.42-11.42 0-3.05-1.19-5.92-3.34-8.08"/></svg></span>Chat on WhatsApp</a>
</div>
<nav class="e-links" aria-label="Helpful links"><a href="/">Home</a></nav>
