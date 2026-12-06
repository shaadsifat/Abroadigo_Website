<?php
/**
 * Decorative flight path: dashed route, pulsing start/end dots and a red
 * plane flying along it (PLAN 4.4 #2). Pure SVG + CSS offset-path.
 * Vars: $d (path in the viewBox), $vb viewBox, $class, $from/$to [x,y] dots, $dur seconds.
 */
$d ??= 'M40 420 C 260 300, 380 460, 620 320 S 980 80, 1160 120';
$vb ??= '0 0 1200 500';
$class ??= '';
$dur ??= 14;
?>
<svg class="flight <?= e($class) ?>" viewBox="<?= e($vb) ?>" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">
  <path class="flight__path" d="<?= e($d) ?>"/>
  <?php if (!empty($from)): ?><circle class="flight__dot flight__dot--pulse" cx="<?= (float) $from[0] ?>" cy="<?= (float) $from[1] ?>" r="5"/><circle class="flight__dot" cx="<?= (float) $from[0] ?>" cy="<?= (float) $from[1] ?>" r="4"/><?php endif; ?>
  <?php if (!empty($to)): ?><circle class="flight__dot flight__dot--pulse" cx="<?= (float) $to[0] ?>" cy="<?= (float) $to[1] ?>" r="5" style="fill:var(--red-600)"/><circle cx="<?= (float) $to[0] ?>" cy="<?= (float) $to[1] ?>" r="4" fill="#DC0D1D"/><?php endif; ?>
  <g class="flight__plane" style="offset-path: path('<?= e($d) ?>'); animation-duration: <?= (float) $dur ?>s">
    <path d="M14 0 L-2 -3 L-8 -12 L-11 -12 L-6 -3 L-12 -2 L-15 -6 L-17 -6 L-15 0 L-17 6 L-15 6 L-12 2 L-6 3 L-11 12 L-8 12 L-2 3 Z"/>
  </g>
</svg>
