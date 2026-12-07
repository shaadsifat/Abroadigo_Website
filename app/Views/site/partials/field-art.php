<?php
/** Animated flat illustration for a field of study. Var: $art (business|computing|engineering|creative|hospitality|research).
 *  Colours: navy #0B3B6F, blue #2F6FB8, sky #8DB8E8, pale #DCE8F6, red #DC0D1D, gold #F5B83D. Motion classes live in site.css (.fa-*). */
$art = in_array($art ?? '', ['business', 'computing', 'engineering', 'creative', 'hospitality', 'research'], true) ? $art : 'research';
$gear = static fn (float $x, float $y, float $r, string $c, string $cls) => sprintf(
    '<g class="%s" style="transform-origin:%spx %spx"><circle cx="%s" cy="%s" r="%s" fill="none" stroke="%s" stroke-width="%s" stroke-dasharray="%s %s"/><circle cx="%s" cy="%s" r="%s" fill="%s"/><circle cx="%s" cy="%s" r="%s" fill="#EEF4FB"/></g>',
    $cls, $x, $y, $x, $y, $r, $c, $r * .42, round($r * .36, 2), round($r * .3, 2), $x, $y, $r * .82, $c, $x, $y, $r * .32);
?>
<svg class="fa fa--<?= $art ?>" viewBox="0 0 320 220" aria-hidden="true" focusable="false">
  <circle class="fa-blob" cx="160" cy="112" r="98" fill="#EEF4FB"/>
  <g class="fa-orbit" style="transform-origin:160px 112px"><circle cx="160" cy="112" r="106" fill="none" stroke="#8DB8E8" stroke-width="1.4" stroke-dasharray="2 7" stroke-linecap="round"/><circle cx="266" cy="112" r="4.5" fill="#DC0D1D"/></g>
<?php if ($art === 'business'): ?>
  <rect x="70" y="182" width="180" height="3" rx="1.5" fill="#0B3B6F"/>
  <rect class="fa-grow" style="--t:0s" x="98" y="142" width="24" height="40" rx="4" fill="#8DB8E8"/>
  <rect class="fa-grow" style="--t:.15s" x="130" y="118" width="24" height="64" rx="4" fill="#2F6FB8"/>
  <rect class="fa-grow" style="--t:.3s" x="162" y="96" width="24" height="86" rx="4" fill="#0B3B6F"/>
  <rect class="fa-grow" style="--t:.45s" x="194" y="70" width="24" height="112" rx="4" fill="#DC0D1D"/>
  <path class="fa-draw" d="M92 132 L126 108 L158 92 L190 64 L228 40" fill="none" stroke="#0B3B6F" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" pathLength="100"/>
  <path class="fa-pop" d="M216 36 L232 37 L230 53" fill="none" stroke="#0B3B6F" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
  <g class="fa-bob" style="--t:.4s"><circle cx="252" cy="118" r="15" fill="#F5B83D"/><circle cx="252" cy="118" r="10" fill="none" stroke="#fff" stroke-width="2" opacity=".7"/><text x="252" y="123" font-size="13" font-weight="800" text-anchor="middle" fill="#fff" font-family="sans-serif">$</text></g>
  <g class="fa-spin-slow" style="transform-origin:74px 74px"><circle cx="74" cy="74" r="18" fill="#2F6FB8"/><path d="M74 74 L74 56 A18 18 0 0 1 91 80 Z" fill="#DC0D1D"/></g>
<?php elseif ($art === 'computing'): ?>
  <rect x="94" y="52" width="132" height="92" rx="9" fill="#0B3B6F"/>
  <rect x="102" y="60" width="116" height="76" rx="4" fill="#12497F"/>
  <rect class="fa-type" style="--t:0s" x="110" y="70" width="46" height="6" rx="3" fill="#FFB4BA"/>
  <rect class="fa-type" style="--t:.3s" x="118" y="83" width="72" height="6" rx="3" fill="#8DB8E8"/>
  <rect class="fa-type" style="--t:.6s" x="118" y="96" width="54" height="6" rx="3" fill="#fff" opacity=".85"/>
  <rect class="fa-type" style="--t:.9s" x="110" y="109" width="64" height="6" rx="3" fill="#8DB8E8"/>
  <rect class="fa-blink" x="178" y="108" width="3" height="9" fill="#fff"/>
  <path d="M80 144 H240 L232 156 H88 Z" fill="#2F6FB8"/><rect x="146" y="144" width="28" height="4" rx="2" fill="#0B3B6F"/>
  <?= $gear(254, 76, 17, '#2F6FB8', 'fa-spin') ?>
  <?= $gear(274, 104, 10, '#DC0D1D', 'fa-spin-r') ?>
  <g class="fa-bob" style="--t:.2s"><path d="M52 88 a14 14 0 0 1 22 -14 a16 16 0 0 1 30 6 a11 11 0 0 1 -2 22 H58 a12 12 0 0 1 -6 -14 Z" fill="#fff" stroke="#8DB8E8" stroke-width="2"/>
    <circle class="fa-blink" style="--t:0s" cx="70" cy="92" r="2.6" fill="#2F6FB8"/><circle class="fa-blink" style="--t:.3s" cx="80" cy="92" r="2.6" fill="#2F6FB8"/><circle class="fa-blink" style="--t:.6s" cx="90" cy="92" r="2.6" fill="#2F6FB8"/></g>
<?php elseif ($art === 'engineering'): ?>
  <?= $gear(116, 122, 34, '#0B3B6F', 'fa-spin') ?>
  <?= $gear(166, 86, 21, '#2F6FB8', 'fa-spin-r') ?>
  <g class="fa-spin-slow" style="transform-origin:236px 92px">
    <ellipse cx="236" cy="92" rx="34" ry="12" fill="none" stroke="#2F6FB8" stroke-width="2.5"/>
    <ellipse cx="236" cy="92" rx="34" ry="12" fill="none" stroke="#2F6FB8" stroke-width="2.5" transform="rotate(60 236 92)"/>
    <ellipse cx="236" cy="92" rx="34" ry="12" fill="none" stroke="#2F6FB8" stroke-width="2.5" transform="rotate(-60 236 92)"/>
    <circle cx="270" cy="92" r="4" fill="#0B3B6F"/><circle cx="219" cy="63" r="4" fill="#0B3B6F"/><circle cx="219" cy="121" r="4" fill="#0B3B6F"/>
  </g>
  <circle cx="236" cy="92" r="7" fill="#DC0D1D"/>
  <path d="M206 150 v18 l-14 22 h44 l-14 -22 v-18 Z" fill="#fff" stroke="#0B3B6F" stroke-width="3" stroke-linejoin="round" transform="translate(30 -8)"/>
  <path d="M226 172 l-8 13 h40 l-8 -13 Z" fill="#DC0D1D" opacity=".85" transform="translate(4 -6)"/>
  <circle class="fa-rise" style="--t:0s" cx="238" cy="168" r="3" fill="#8DB8E8"/><circle class="fa-rise" style="--t:.8s" cx="244" cy="172" r="2.4" fill="#8DB8E8"/><circle class="fa-rise" style="--t:1.5s" cx="234" cy="174" r="2" fill="#8DB8E8"/>
<?php elseif ($art === 'creative'): ?>
  <path d="M120 186 L150 62 M200 186 L170 62 M160 186 V150" stroke="#0B3B6F" stroke-width="4" stroke-linecap="round"/>
  <rect x="96" y="48" width="128" height="96" rx="6" fill="#fff" stroke="#0B3B6F" stroke-width="3"/>
  <circle class="fa-bob" style="--t:.3s" cx="196" cy="74" r="11" fill="#F5B83D"/>
  <path d="M100 132 L132 96 L154 118 L172 100 L220 140 H100 Z" fill="#8DB8E8"/>
  <path class="fa-draw" d="M110 78 C 130 58, 150 96, 172 70" fill="none" stroke="#DC0D1D" stroke-width="5" stroke-linecap="round" pathLength="100"/>
  <g class="fa-swing" style="transform-origin:246px 150px"><rect x="241" y="96" width="10" height="56" rx="3" fill="#DC0D1D" transform="rotate(24 246 150)"/><path d="M246 150 l-6 14 l12 -2 Z" fill="#0B3B6F" transform="rotate(24 246 150)"/></g>
  <g class="fa-pulse" style="transform-origin:66px 140px"><circle cx="66" cy="140" r="20" fill="#DC0D1D"/><path d="M60 130 L76 140 L60 150 Z" fill="#fff"/></g>
  <circle class="fa-blink" style="--t:.2s" cx="68" cy="76" r="5" fill="#2F6FB8"/><circle class="fa-blink" style="--t:.7s" cx="258" cy="68" r="4" fill="#F5B83D"/>
<?php elseif ($art === 'hospitality'): ?>
  <path class="fa-rise" style="--t:0s" d="M140 78 c-8 -10 8 -16 0 -28" fill="none" stroke="#8DB8E8" stroke-width="4" stroke-linecap="round"/>
  <path class="fa-rise" style="--t:.7s" d="M160 72 c-8 -10 8 -16 0 -28" fill="none" stroke="#8DB8E8" stroke-width="4" stroke-linecap="round"/>
  <path class="fa-rise" style="--t:1.4s" d="M180 78 c-8 -10 8 -16 0 -28" fill="none" stroke="#8DB8E8" stroke-width="4" stroke-linecap="round"/>
  <path d="M104 150 a56 56 0 0 1 112 0 Z" fill="#2F6FB8"/><path d="M122 132 a40 40 0 0 1 30 -26" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".5"/>
  <circle cx="160" cy="90" r="7" fill="#0B3B6F"/>
  <rect x="88" y="150" width="144" height="9" rx="4.5" fill="#0B3B6F"/>
  <g class="fa-bob" style="--t:.5s"><rect x="46" y="120" width="44" height="52" rx="7" fill="#DC0D1D"/><path d="M58 120 v-8 h20 v8" fill="none" stroke="#0B3B6F" stroke-width="4"/><rect x="46" y="138" width="44" height="5" fill="#fff" opacity=".5"/></g>
  <g class="fa-swing" style="transform-origin:262px 160px"><path d="M244 172 a18 18 0 0 1 36 0 Z" fill="#F5B83D"/><rect x="240" y="172" width="44" height="5" rx="2.5" fill="#0B3B6F"/><circle cx="262" cy="151" r="3.5" fill="#0B3B6F"/></g>
  <path class="fa-blink" style="--t:.4s" d="M250 70 l3 8 l8 3 l-8 3 l-3 8 l-3 -8 l-8 -3 l8 -3 Z" fill="#F5B83D"/>
<?php else: /* research */ ?>
  <rect x="78" y="166" width="96" height="16" rx="3" fill="#0B3B6F"/>
  <rect x="86" y="150" width="84" height="16" rx="3" fill="#DC0D1D"/>
  <rect x="80" y="134" width="90" height="16" rx="3" fill="#2F6FB8"/>
  <g class="fa-bob" style="--t:.2s"><path d="M125 104 L162 118 L125 132 L88 118 Z" fill="#0B3B6F"/><path d="M106 124 v10 c12 8 26 8 38 0 v-10" fill="#0B3B6F"/><path d="M162 118 v16" stroke="#F5B83D" stroke-width="3" stroke-linecap="round"/><circle cx="162" cy="136" r="3.5" fill="#F5B83D"/></g>
  <rect x="194" y="54" width="78" height="104" rx="6" fill="#fff" stroke="#8DB8E8" stroke-width="2"/>
  <rect x="206" y="70" width="48" height="5" rx="2.5" fill="#0B3B6F"/><rect x="206" y="84" width="54" height="4" rx="2" fill="#8DB8E8"/><rect x="206" y="96" width="40" height="4" rx="2" fill="#8DB8E8"/><rect x="206" y="108" width="50" height="4" rx="2" fill="#8DB8E8"/>
  <path class="fa-draw" d="M206 140 L222 128 L234 134 L254 118" fill="none" stroke="#DC0D1D" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" pathLength="100"/>
  <g class="fa-scan"><circle cx="230" cy="100" r="17" fill="rgb(255 255 255 / .35)" stroke="#0B3B6F" stroke-width="5"/><path d="M242 112 L256 126" stroke="#0B3B6F" stroke-width="7" stroke-linecap="round"/></g>
  <g class="fa-glow" style="transform-origin:76px 70px"><circle cx="76" cy="70" r="26" fill="#F5B83D" opacity=".22"/></g>
  <path d="M66 70 a10 10 0 1 1 20 0 c0 6 -5 8 -5 14 h-10 c0 -6 -5 -8 -5 -14 Z" fill="#F5B83D"/><rect x="71" y="86" width="10" height="5" rx="2" fill="#0B3B6F"/>
<?php endif; ?>
</svg>
