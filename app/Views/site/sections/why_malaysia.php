<?php
/** Why Malaysia: tick reasons (left) + illustrated map card (right): Dhaka → KL flight, KL hub,
 *  Klang Valley zoom with one dot per university, a cycling university chip and a student photo. */
use App\Core\DB;
use App\Services\Sections;
use App\Services\SiteData;

$points = array_values(array_filter($d['points'] ?? [], static fn ($p) => trim((string) ($p['title'] ?? '')) !== ''));
$btn = Sections::button($d['button'] ?? null);
$ids = array_values(array_filter(array_map(static fn ($r) => (int) ($r['image'] ?? 0), $d['images'] ?? [])));
if (!$ids && !empty($d['image'])) { $ids = [(int) $d['image']]; } // older single-photo data
$photos = array_values(array_filter(array_map(static fn ($id) => media_picture($id, 'why_photo', ['class' => 'wm__img']), $ids)));
$from = trim((string) ($d['from'] ?? '')) ?: 'Dhaka';

// Map projection (Peninsular Malaysia): x = (lng - 99.9) * 92 + 26, y = (6.8 - lat) * 92 + 14; the bottom 100 px of the 640 × 640 viewBox hold the chip + note.
$P = static fn (float $lat, float $lng): array => [round(($lng - 99.9) * 92 + 26, 1), round((6.8 - $lat) * 92 + 14, 1)];
$outline = [[6.70,100.20],[6.66,100.32],[6.45,100.80],[6.05,101.05],[5.78,101.15],[5.72,101.60],[5.90,101.90],[6.20,102.10],[6.15,102.35],[5.80,102.75],
  [5.40,103.10],[4.75,103.45],[4.20,103.45],[3.85,103.35],[3.20,103.45],[2.60,103.75],[2.35,103.85],[2.00,104.10],[1.50,104.28],[1.38,104.00],
  [1.45,103.75],[1.27,103.50],[1.40,103.35],[1.75,102.95],[2.05,102.55],[2.20,102.20],[2.45,101.85],[2.75,101.55],[3.00,101.30],[3.50,101.00],
  [3.90,100.70],[4.25,100.60],[4.70,100.55],[5.15,100.35],[5.50,100.40],[5.90,100.30],[6.30,100.15]];
$pts = array_map(static fn ($c) => $P($c[0], $c[1]), $outline);
// Smooth closed path (Catmull-Rom → cubic Bézier).
$n = count($pts); $path = 'M' . $pts[0][0] . ' ' . $pts[0][1];
for ($i = 0; $i < $n; $i++) {
    [$p0, $p1, $p2, $p3] = [$pts[($i - 1 + $n) % $n], $pts[$i], $pts[($i + 1) % $n], $pts[($i + 2) % $n]];
    $path .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6, $p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6, $p2[0], $p2[1]);
}
$path .= 'Z';
[$klx, $kly] = $P(3.08, 101.66);

// Universities on the zoom circle (centre Klang Valley).
$unis = DB::all("SELECT slug, name, short_name, city, country, map_lat, map_lng, logo_media_id FROM universities WHERE status = 'published' ORDER BY sort_order, name");
$zx = 500; $zy = 290; $zr = 112; $zs = 430; $zc = [2.98, 101.68];
$dots = []; $seen = [];
foreach ($unis as $u) {
    if (!($c = SiteData::coords($u))) { continue; }
    $k = round($c[0], 2) . ',' . round($c[1], 2); $j = $seen[$k] = ($seen[$k] ?? -1) + 1;
    $dx = ($c[1] - $zc[1]) * $zs + ($j ? cos($j * 2.1) * 11 : 0); $dy = -($c[0] - $zc[0]) * $zs + ($j ? sin($j * 2.1) * 11 : 0);
    $len = hypot($dx, $dy); if ($len > $zr - 14) { $dx *= ($zr - 14) / $len; $dy *= ($zr - 14) / $len; }
    $dots[] = ['x' => round($zx + $dx, 1), 'y' => round($zy + $dy, 1), 'u' => $u];
}
$note = str_replace('{n}', (string) count($unis), trim((string) ($d['map_note'] ?? '')));
// City labels inside the zoom.
$labels = ['Kuala Lumpur' => [3.139, 101.687], 'Cyberjaya' => [2.922, 101.650], 'Nilai' => [2.817, 101.800], 'Shah Alam' => [3.073, 101.518]];
?>
<?= $this->partial('site/sections/_open', ['extra' => 'wm-sec']) ?>
  <div class="container wm">
    <div class="wm__copy">
      <?php if (($d['eyebrow'] ?? '') !== ''): ?><p class="eyebrow" data-reveal><?= eyebrow_html($d['eyebrow']) ?></p><?php endif; ?>
      <h2 class="wm__title" data-reveal><?= e($d['title']) ?></h2>
      <?php if (($d['intro'] ?? '') !== ''): ?><p class="wm__intro" data-reveal><?= e($d['intro']) ?></p><?php endif; ?>
      <?php if ($points): ?>
        <ul class="wm__list">
          <?php foreach ($points as $i => $p): ?>
            <li class="wm__item" data-reveal style="--d:<?= $i ?>">
              <span class="wm__tick"><?= icon('check') ?></span>
              <div><b><?= e($p['title']) ?></b><?php if (trim((string) ($p['text'] ?? '')) !== ''): ?><span><?= e($p['text']) ?></span><?php endif; ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <?php if ($btn !== ''): ?><div class="wm__btn" data-reveal><?= $btn ?></div><?php endif; ?>
    </div>

    <div class="wm__map" data-reveal="zoom" data-js="<?= e(asset('js/why-map.js')) ?>">
      <svg class="wm__svg" viewBox="0 0 640 640" role="img" aria-label="Map of Peninsular Malaysia: a flight from <?= e($from) ?> to Kuala Lumpur, and <?= count($dots) ?> universities around the Klang Valley">
        <defs>
          <radialGradient id="wm-glow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#DC0D1D" stop-opacity=".35"/><stop offset="1" stop-color="#DC0D1D" stop-opacity="0"/></radialGradient>
          <clipPath id="wm-zoom"><circle cx="<?= $zx ?>" cy="<?= $zy ?>" r="<?= $zr ?>"/></clipPath>
        </defs>
        <path class="wm__land" d="<?= e($path) ?>"/>
        <circle class="wm__isle" cx="<?= $P(5.38, 100.27)[0] ?>" cy="<?= $P(5.38, 100.27)[1] ?>" r="4"/>
        <text class="wm__region" x="<?= $P(4.5, 101.75)[0] ?>" y="<?= $P(4.5, 101.75)[1] ?>">MALAYSIA</text>
        <!-- flight from Bangladesh -->
        <path class="wm__flight" id="wm-route" d="M 18 -6 C 70 60, 120 150, <?= $klx ?> <?= $kly ?>"/>
        <g class="wm__plane"><path d="M-8 0 L8 0 M1 -7 L5 0 L1 7 M-6 -3.5 L-4 0 L-6 3.5"/><animateMotion dur="5.5s" repeatCount="3" fill="freeze" rotate="auto" keyPoints="0;1;1" keyTimes="0;.75;1" calcMode="linear"><mpath href="#wm-route"/></animateMotion></g>
        <g class="wm__from" transform="translate(26 30)"><rect x="-4" y="-15" width="<?= 26 + mb_strlen($from) * 7.4 ?>" height="24" rx="12"/><circle cx="8" cy="-3" r="3.5"/><text x="17" y="1"><?= e($from) ?></text></g>
        <!-- KL hub -->
        <circle cx="<?= $klx ?>" cy="<?= $kly ?>" r="34" fill="url(#wm-glow)"/>
        <circle class="wm__pulse" cx="<?= $klx ?>" cy="<?= $kly ?>" r="7"/>
        <circle class="wm__hub" cx="<?= $klx ?>" cy="<?= $kly ?>" r="6"/>
        <!-- leader lines to the zoom -->
        <line class="wm__lead" x1="<?= $klx ?>" y1="<?= $kly - 6 ?>" x2="<?= $zx - $zr * .72 ?>" y2="<?= $zy - $zr * .7 ?>"/>
        <line class="wm__lead" x1="<?= $klx ?>" y1="<?= $kly + 6 ?>" x2="<?= $zx - $zr * .72 ?>" y2="<?= $zy + $zr * .7 ?>"/>
        <!-- zoom: Klang Valley -->
        <g class="wm__zoom">
          <circle class="wm__zbg" cx="<?= $zx ?>" cy="<?= $zy ?>" r="<?= $zr ?>"/>
          <g clip-path="url(#wm-zoom)">
            <g class="wm__zgrid"><?php for ($g = -5; $g <= 5; $g++): ?><line x1="<?= $zx + $g * 24 ?>" y1="<?= $zy - $zr ?>" x2="<?= $zx + $g * 24 ?>" y2="<?= $zy + $zr ?>"/><line x1="<?= $zx - $zr ?>" y1="<?= $zy + $g * 24 ?>" x2="<?= $zx + $zr ?>" y2="<?= $zy + $g * 24 ?>"/><?php endfor; ?></g>
            <?php foreach ($labels as $lb => [$la, $lo]): ?><text class="wm__city" x="<?= round($zx + ($lo - $zc[1]) * $zs, 1) ?>" y="<?= round($zy - ($la - $zc[0]) * $zs - 12, 1) ?>"><?= e($lb) ?></text><?php endforeach; ?>
          </g>
          <circle class="wm__zring" cx="<?= $zx ?>" cy="<?= $zy ?>" r="<?= $zr ?>"/>
          <?php foreach ($dots as $i => $dt): ?><circle class="wm__dot" data-wm-dot="<?= $i ?>" cx="<?= $dt['x'] ?>" cy="<?= $dt['y'] ?>" r="5.5"/><?php endforeach; ?>
          <text class="wm__ztitle" x="<?= $zx ?>" y="<?= $zy + $zr + 22 ?>">KLANG VALLEY</text>
        </g>
      </svg>
      <?php if ($photos): ?><div class="wm__photo"><?php foreach ($photos as $k => $ph): ?><figure class="wm__ph<?= $k === 0 ? ' is-on' : '' ?>" data-wm-photo><?= $ph ?></figure><?php endforeach; ?></div><?php endif; ?>
      <?php if ($dots): ?>
        <div class="wm__chips" aria-live="off">
          <?php foreach ($dots as $i => $dt): $u = $dt['u']; $logo = $u['logo_media_id'] ? media_picture((int) $u['logo_media_id'], 'uni_logo', ['sizes' => '36px', 'alt' => '']) : ''; ?>
            <a class="wm__chip<?= $i === 0 ? ' is-on' : '' ?>" data-wm-chip="<?= $i ?>" href="/universities/<?= e($u['slug']) ?>"<?= $i ? ' tabindex="-1"' : '' ?>>
              <span class="wm__clogo"><?= $logo !== '' ? $logo : e(SiteData::monogram($u)) ?></span>
              <span class="wm__ctext"><b><?= e($u['name']) ?></b><small><?= icon('map-pin', 'icon icon--xs') ?><?= e(SiteData::location($u)) ?></small></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($note !== ''): ?><p class="wm__note"><?= icon('graduation-cap', 'icon icon--sm') ?><?= e($note) ?></p><?php endif; ?>
    </div>
  </div>
</section>
