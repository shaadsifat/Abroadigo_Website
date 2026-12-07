<?php
/** S7 Your study journey: a picture story. One wide illustrated world, one scene per process step;
 *  desktop pins under the sticky header and the camera + every action are scrubbed by scroll only.
 *  Phones: the same world as a swipe slider that moves on by itself. Captions = step titles (Process Steps). */
use App\Core\DB;
use App\Services\Sections;

$steps = DB::all('SELECT title FROM process_steps WHERE is_visible = 1 ORDER BY sort_order, id');
if (!$steps) { return; }
$n = count($steps);
$btn = Sections::button($d['button'] ?? null);
$W = 600; $G = 262; // scene width, ground line
// data-fx: "prop:from>to@a,b" (props x, y = px; r = deg; s = scale; o = opacity; range inside the scene's action, default 0,1)
$fx = static fn (string $spec) => ' data-fx="' . e($spec) . '"';
$stu = static fn (float $x, string $extra = '') => '<g transform="translate(' . $x . ' ' . 262 . ')"><use href="#jr-stu"' . $extra . '/></g>';
$N = '#0B3B6F'; $B = '#2F6FB8'; $S = '#8DB8E8'; $P = '#DCE8F6'; $R = '#DC0D1D'; $Y = '#F5B83D';
$uni = static fn (float $x, float $w, float $h, string $c = '#0B3B6F') => sprintf(
    '<rect x="%1$s" y="%2$s" width="%3$s" height="%4$s" fill="#fff" stroke="%5$s" stroke-width="3"/><path d="M%6$s %2$s L%7$s %8$s L%9$s %2$s Z" fill="%5$s"/>'
    . '<rect x="%10$s" y="%11$s" width="6" height="%12$s" fill="#8DB8E8"/><rect x="%13$s" y="%11$s" width="6" height="%12$s" fill="#8DB8E8"/><rect x="%14$s" y="%11$s" width="6" height="%12$s" fill="#8DB8E8"/>',
    $x - $w / 2, 262 - $h, $w, $h, $c, $x - $w / 2 - 8, $x, 262 - $h - $w * .32, $x + $w / 2 + 8,
    $x - $w * .3, 262 - $h + 14, $h - 26, $x - 3, $x + $w * .3 - 6);
$check = static fn (float $x, float $y, float $r = 12) => sprintf('<circle cx="%s" cy="%s" r="%s" fill="#25B25A"/><path d="M%s %s l%s %s l%s %s" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>',
    $x, $y, $r, $x - $r * .42, $y, $r * .32, $r * .34, $r * .58, -$r * .66);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'jr-sec']) ?>
  <div class="jr" data-js="<?= e(asset('js/journey.js')) ?>" style="--n:<?= $n ?>">
    <div class="jr__pin">
      <div class="jr__stage">
        <svg class="jr__svg" viewBox="0 0 600 340" preserveAspectRatio="xMidYMax slice" role="img" aria-label="Illustrated study journey in <?= $n ?> steps, from the first WhatsApp message to studying in Malaysia">
          <defs>
            <linearGradient id="jr-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#E4EFFB"/><stop offset="1" stop-color="#F7FAFE"/></linearGradient>
            <g id="jr-stu">
              <rect x="-15" y="-50" width="7" height="21" rx="3" fill="<?= $N ?>"/>
              <rect x="-7" y="-27" width="5" height="27" rx="2.5" fill="<?= $N ?>"/><rect x="2" y="-27" width="5" height="27" rx="2.5" fill="<?= $N ?>"/>
              <rect x="-11" y="-54" width="22" height="30" rx="8" fill="<?= $R ?>"/>
              <rect x="8" y="-51" width="5" height="19" rx="2.5" fill="<?= $R ?>"/><circle cx="10.5" cy="-31" r="3" fill="#C68B59"/>
              <circle cx="0" cy="-64" r="9.5" fill="#C68B59"/><path d="M-10 -66 a10 10 0 0 1 20 -1 c-6 -3 -12 -2 -20 1 Z" fill="#2B1B12"/>
            </g>
            <g id="jr-stu2">
              <rect x="8" y="-50" width="7" height="21" rx="3" fill="<?= $R ?>"/>
              <rect x="-7" y="-27" width="5" height="27" rx="2.5" fill="#3A4A5C"/><rect x="2" y="-27" width="5" height="27" rx="2.5" fill="#3A4A5C"/>
              <path d="M-12 -52 h24 l3 30 h-30 Z" fill="<?= $B ?>"/>
              <rect x="-14" y="-50" width="5" height="19" rx="2.5" fill="<?= $B ?>"/><circle cx="-11.5" cy="-31" r="3" fill="#B98058"/>
              <path d="M-12 -60 a12 12 0 0 1 24 0 v10 c-6 5 -18 5 -24 0 Z" fill="<?= $N ?>"/><circle cx="0" cy="-62" r="7.5" fill="#B98058"/>
            </g>
            <path id="jr-cloud" d="M0 0 a12 12 0 0 1 22 -8 a16 16 0 0 1 30 4 a10 10 0 0 1 4 20 H2 a10 10 0 0 1 -2 -16 Z"/>
          </defs>
          <rect width="600" height="340" fill="url(#jr-sky)"/>
          <circle cx="520" cy="70" r="34" fill="#FFE9B8" opacity=".7"/>
          <g class="jr__far" data-par=".2"><?php for ($c = 0; $c < $n + 2; $c++): ?><use href="#jr-cloud" fill="#fff" transform="translate(<?= $c * 330 + 60 ?> <?= 50 + ($c % 3) * 22 ?>) scale(<?= 1 + ($c % 2) * .4 ?>)"/><?php endfor; ?></g>
          <g data-par=".45"><path d="M-50 262 <?php for ($h = 0; $h <= $n * 2 + 2; $h++): ?>Q <?= $h * 330 + 115 ?> <?= 196 + ($h % 3) * 14 ?> <?= $h * 330 + 280 ?> 262 <?php endfor; ?> V340 H-50 Z" fill="#DCE8F6" opacity=".7"/></g>
          <g class="jr__world" data-par="1">
            <rect x="-600" y="<?= $G ?>" width="<?= ($n + 2) * $W ?>" height="80" fill="#EEF4FB"/>
            <rect x="-600" y="<?= $G ?>" width="<?= ($n + 2) * $W ?>" height="22" fill="#CFDBE8"/>
            <line x1="-600" y1="<?= $G + 11 ?>" x2="<?= ($n + 1) * $W ?>" y2="<?= $G + 11 ?>" stroke="#fff" stroke-width="2.5" stroke-dasharray="16 14"/>

            <!-- 1 WhatsApp connect: home in Bangladesh -->
            <g data-scene="0">
              <path d="M52 262 C50 220 56 190 60 168" stroke="#7A5A3A" stroke-width="6" fill="none" stroke-linecap="round"/>
              <path d="M60 168 c-20 -6 -34 4 -40 14 c14 -10 28 -8 40 -14 c-4 -18 -20 -24 -32 -22 c16 2 26 10 32 22 c10 -16 28 -18 38 -12 c-14 0 -28 6 -38 12 c18 -2 30 8 34 18 c-12 -8 -24 -14 -34 -18 Z" fill="#4BA36B"/>
              <rect x="100" y="170" width="150" height="92" fill="#fff" stroke="<?= $N ?>" stroke-width="3"/><path d="M90 172 L175 112 L260 172 Z" fill="<?= $R ?>"/>
              <rect x="160" y="212" width="30" height="50" fill="<?= $N ?>"/><rect x="114" y="190" width="30" height="26" fill="<?= $S ?>"/><rect x="206" y="190" width="30" height="26" fill="<?= $S ?>"/>
              <?= $stu(330) ?><rect x="332" y="200" width="9" height="15" rx="2" fill="#1B2733"/>
              <g transform="translate(372 110)"><g<?= $fx('o:0>1 s:.3>1 y:20>0@.05,.35') ?>><rect x="0" y="0" width="96" height="36" rx="12" fill="#fff" stroke="<?= $S ?>" stroke-width="2"/><circle cx="16" cy="18" r="8" fill="#25D366"/><rect x="30" y="12" width="52" height="5" rx="2.5" fill="<?= $S ?>"/><rect x="30" y="21" width="36" height="5" rx="2.5" fill="<?= $P ?>"/></g></g>
              <g transform="translate(404 156)"><g<?= $fx('o:0>1 s:.3>1 y:20>0@.35,.65') ?>><rect x="0" y="0" width="92" height="32" rx="12" fill="#D9FDD3" stroke="#9FD99A" stroke-width="2"/><rect x="12" y="10" width="56" height="5" rx="2.5" fill="#6CBF6A"/><rect x="12" y="19" width="40" height="5" rx="2.5" fill="#A6DDA3"/></g></g>
              <g transform="translate(500 104)"><g<?= $fx('o:0>1 s:0>1@.7,.95') ?>><path d="M0 8 C0 -4 -16 -4 -16 6 C-16 14 0 22 0 26 C0 22 16 14 16 6 C16 -4 0 -4 0 8 Z" fill="<?= $R ?>"/></g></g>
            </g>

            <!-- 2 University choice -->
            <g data-scene="1" transform="translate(<?= $W ?> 0)">
              <?= $stu(110) ?>
              <g transform="translate(140 196)"><circle r="13" fill="none" stroke="<?= $N ?>" stroke-width="4"/><path d="M9 9 L20 20" stroke="<?= $N ?>" stroke-width="5" stroke-linecap="round"/></g>
              <g<?= $fx('o:1>.4@.55,.85') ?>><?= $uni(260, 90, 74) ?></g>
              <g><?= $uni(380, 100, 92, $R) ?></g>
              <g<?= $fx('o:1>.4@.55,.85') ?>><?= $uni(500, 90, 70) ?></g>
              <g transform="translate(380 92)"><g<?= $fx('y:-150>0 o:0>1@.1,.55') ?>><path d="M0 26 C-12 10 -18 2 -18 -8 a18 18 0 0 1 36 0 C18 2 12 10 0 26 Z" fill="<?= $R ?>"/><circle cy="-8" r="7" fill="#fff"/></g></g>
              <g transform="translate(420 70)"><g<?= $fx('s:0>1 o:0>1@.6,.85') ?>><?= $check(0, 0, 13) ?></g></g>
            </g>

            <!-- 3 Offer letter -->
            <g data-scene="2" transform="translate(<?= 2 * $W ?> 0)">
              <rect x="440" y="196" width="8" height="66" fill="<?= $N ?>"/><rect x="420" y="170" width="48" height="32" rx="12" fill="<?= $B ?>"/><rect x="460" y="150" width="4" height="22" fill="<?= $R ?>"/><rect x="460" y="150" width="16" height="10" fill="<?= $R ?>"/>
              <?= $stu(220) ?>
              <g transform="translate(300 172)"><g<?= $fx('x:-330>0 y:-120>0 r:-30>0 o:0>1@0,.45') ?>><rect x="-32" y="-21" width="64" height="42" rx="4" fill="#fff" stroke="<?= $N ?>" stroke-width="2.5"/><path d="M-32 -21 L0 4 L32 -21" fill="none" stroke="<?= $N ?>" stroke-width="2.5"/></g></g>
              <g transform="translate(300 130)"><g<?= $fx('y:40>0 o:0>1@.45,.75') ?>><rect x="-26" y="-36" width="52" height="64" rx="4" fill="#fff" stroke="<?= $S ?>" stroke-width="2"/><rect x="-16" y="-24" width="32" height="5" rx="2.5" fill="<?= $N ?>"/><rect x="-16" y="-12" width="32" height="4" rx="2" fill="<?= $P ?>"/><rect x="-16" y="-3" width="24" height="4" rx="2" fill="<?= $P ?>"/><circle cx="10" cy="14" r="7" fill="<?= $R ?>"/></g></g>
              <g transform="translate(336 92)"><g<?= $fx('s:0>1 o:0>1@.75,.95') ?>><?= $check(0, 0, 13) ?></g></g>
              <?php foreach ([[250, 96, $Y], [360, 70, $R], [380, 120, $B], [262, 132, $R]] as $k => [$cx, $cy, $cc]): ?><g transform="translate(<?= $cx ?> <?= $cy ?>)"><g<?= $fx('o:0>1 s:0>1 r:0>' . (90 + $k * 40) . '@.8,1') ?>><rect x="-4" y="-2" width="8" height="4" fill="<?= $cc ?>"/></g></g><?php endforeach; ?>
            </g>

            <!-- 4 Visa application -->
            <g data-scene="3" transform="translate(<?= 3 * $W ?> 0)">
              <?= $stu(110) ?><g transform="translate(150 262)"><use href="#jr-stu2"/></g>
              <rect x="210" y="214" width="250" height="10" rx="3" fill="<?= $N ?>"/><rect x="222" y="224" width="8" height="38" fill="<?= $N ?>"/><rect x="440" y="224" width="8" height="38" fill="<?= $N ?>"/>
              <?php foreach ([[262, '0,.25', '.65,.75'], [335, '.2,.45', '.75,.85'], [408, '.4,.65', '.85,.95']] as [$dx, $r1, $r2]): ?>
                <g transform="translate(<?= $dx ?> 180)"><g<?= $fx('y:-110>0 o:0>1@' . $r1) ?>><rect x="-24" y="-30" width="48" height="62" rx="4" fill="#fff" stroke="<?= $S ?>" stroke-width="2"/><rect x="-14" y="-18" width="28" height="5" rx="2.5" fill="<?= $N ?>"/><rect x="-14" y="-7" width="28" height="4" rx="2" fill="<?= $P ?>"/><rect x="-14" y="2" width="20" height="4" rx="2" fill="<?= $P ?>"/><rect x="-14" y="11" width="24" height="4" rx="2" fill="<?= $P ?>"/></g></g>
                <g transform="translate(<?= $dx + 20 ?> 150)"><g<?= $fx('s:0>1 o:0>1@' . $r2) ?>><?= $check(0, 0, 10) ?></g></g>
              <?php endforeach; ?>
            </g>

            <!-- 5 Embassy visit -->
            <g data-scene="4" transform="translate(<?= 4 * $W ?> 0)">
              <rect x="220" y="244" width="220" height="18" fill="<?= $P ?>"/><rect x="236" y="234" width="188" height="10" fill="<?= $P ?>"/>
              <rect x="246" y="168" width="168" height="66" fill="#fff" stroke="<?= $N ?>" stroke-width="3"/><path d="M234 170 L330 124 L426 170 Z" fill="<?= $N ?>"/>
              <?php foreach ([262, 290, 362, 390] as $cx): ?><rect x="<?= $cx ?>" y="178" width="9" height="56" fill="<?= $S ?>"/><?php endforeach; ?>
              <rect x="318" y="196" width="24" height="38" fill="<?= $N ?>"/>
              <line x1="478" y1="262" x2="478" y2="104" stroke="<?= $N ?>" stroke-width="3"/>
              <g transform="translate(480 106)"><g<?= $fx('y:120>0@0,.6') ?>><rect width="46" height="28" fill="#fff"/><?php for ($s = 0; $s < 7; $s++): ?><rect y="<?= $s * 4 ?>" width="46" height="2" fill="<?= $R ?>"/><?php endfor; ?><rect width="20" height="15" fill="<?= $N ?>"/><circle cx="9" cy="7.5" r="4.5" fill="<?= $Y ?>"/></g></g>
              <g<?= $fx('x:-190>0@.15,.9') ?>><?= $stu(296) ?></g>
            </g>

            <!-- 6 Visa received -->
            <g data-scene="5" transform="translate(<?= 5 * $W ?> 0)">
              <rect x="206" y="146" width="188" height="116" rx="8" fill="<?= $N ?>"/>
              <rect x="214" y="150" width="84" height="106" rx="4" fill="#fff"/><rect x="302" y="150" width="84" height="106" rx="4" fill="#fff"/>
              <rect x="226" y="166" width="30" height="36" rx="3" fill="<?= $S ?>"/><rect x="226" y="214" width="56" height="5" rx="2.5" fill="<?= $P ?>"/><rect x="226" y="226" width="44" height="5" rx="2.5" fill="<?= $P ?>"/>
              <g transform="translate(344 204)"><g<?= $fx('o:0>1 s:1.5>1@.38,.5') ?>><circle r="26" fill="none" stroke="<?= $R ?>" stroke-width="3.5"/><circle r="19" fill="none" stroke="<?= $R ?>" stroke-width="1.5"/><path d="M-9 0 l6 6 l12 -12" fill="none" stroke="<?= $R ?>" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></g></g>
              <g transform="translate(344 150)"><g<?= $fx('y:0>-110@.55,.9') ?>><g<?= $fx('y:-120>0@0,.4') ?>><rect x="-8" y="-46" width="16" height="30" rx="6" fill="<?= $R ?>"/><rect x="-22" y="-18" width="44" height="14" rx="4" fill="<?= $N ?>"/><rect x="-24" y="-4" width="48" height="6" rx="2" fill="<?= $R ?>"/></g></g></g>
              <?= $stu(470) ?>
              <?php foreach ([[440, 160], [500, 150], [470, 130]] as $k => [$cx, $cy]): ?><g transform="translate(<?= $cx ?> <?= $cy ?>)"><g<?= $fx('o:0>1 s:0>1 y:10>0@' . (.55 + $k * .1) . ',' . (.75 + $k * .08)) ?>><path d="M0 -8 L2 -2 L8 0 L2 2 L0 8 L-2 2 L-8 0 L-2 -2 Z" fill="<?= $Y ?>"/></g></g><?php endforeach; ?>
            </g>

            <!-- 7 Course payment -->
            <g data-scene="6" transform="translate(<?= 6 * $W ?> 0)">
              <?= $stu(90) ?>
              <g transform="translate(160 190)"><rect x="-38" y="-24" width="76" height="48" rx="7" fill="<?= $N ?>"/><rect x="-38" y="-12" width="76" height="9" fill="<?= $B ?>"/><rect x="-28" y="6" width="14" height="10" rx="2" fill="<?= $Y ?>"/></g>
              <?= $uni(470, 110, 96) ?>
              <path d="M200 180 Q 320 110 440 176" fill="none" stroke="<?= $S ?>" stroke-width="2" stroke-dasharray="3 7"/>
              <?php foreach (['0,.5', '.15,.65', '.3,.8'] as $k => $rr): ?><g transform="translate(200 180)"><g<?= $fx('x:0>240 o:1>1@' . $rr) ?>><g<?= $fx('y:0>-46@' . explode(',', $rr)[0] . ',' . ((explode(',', $rr)[0] + explode(',', $rr)[1]) / 2)) ?>><circle r="10" fill="<?= $Y ?>"/><circle r="6" fill="none" stroke="#fff" stroke-width="1.6" opacity=".8"/></g></g></g><?php endforeach; ?>
              <g transform="translate(520 140)"><g<?= $fx('s:0>1 o:0>1@.8,1') ?>><?= $check(0, 0, 13) ?></g></g>
            </g>

            <!-- 8 Fly to Malaysia -->
            <g data-scene="7" transform="translate(<?= 7 * $W ?> 0)">
              <rect x="44" y="150" width="20" height="112" fill="#fff" stroke="<?= $N ?>" stroke-width="3"/><path d="M30 150 h48 l-6 -26 h-36 Z" fill="<?= $N ?>"/><rect x="40" y="130" width="28" height="12" fill="<?= $S ?>"/>
              <path d="M120 248 Q 360 220 560 70" fill="none" stroke="<?= $S ?>" stroke-width="2" stroke-dasharray="3 8"/>
              <g transform="translate(120 244)"><g<?= $fx('x:0>440 y:0>-178@0,1') ?>><g<?= $fx('r:0>-16@0,.3') ?>>
                <path d="M-34 0 C-34 -8 -26 -10 -14 -10 H26 C34 -10 40 -6 42 0 C40 6 34 8 26 8 H-26 C-32 8 -34 4 -34 0 Z" fill="#fff" stroke="<?= $N ?>" stroke-width="2.5"/>
                <path d="M-4 -2 L-18 -26 H-8 L14 -2 Z" fill="<?= $R ?>"/><path d="M-4 4 L-14 22 H-5 L12 4 Z" fill="<?= $N ?>"/><path d="M-30 -6 L-38 -22 H-30 L-20 -8 Z" fill="<?= $R ?>"/>
                <?php for ($w = 0; $w < 4; $w++): ?><circle cx="<?= 20 - $w * 9 ?>" cy="-3" r="2.2" fill="<?= $S ?>"/><?php endfor; ?>
              </g></g></g>
            </g>

            <!-- 9 Airport pickup in Kuala Lumpur -->
            <g data-scene="8" transform="translate(<?= 8 * $W ?> 0)">
              <g fill="#C9D8EA"><path d="M430 262 V118 l7 -18 l7 18 V262 Z"/><path d="M470 262 V118 l7 -18 l7 18 V262 Z"/><rect x="444" y="150" width="26" height="5"/><rect x="380" y="190" width="34" height="72"/><rect x="500" y="170" width="40" height="92"/><rect x="548" y="200" width="30" height="62"/></g>
              <g<?= $fx('o:1>0@.72,.88') ?>><?= $stu(330) ?><rect x="342" y="236" width="20" height="26" rx="4" fill="<?= $B ?>"/></g>
              <g transform="translate(250 262)"><g<?= $fx('o:0>1@0,.01') ?>><g<?= $fx('x:-420>0@0,.62') ?>>
                <path d="M-62 -10 V-34 C-62 -42 -56 -46 -48 -46 H18 C28 -46 34 -42 40 -34 L54 -22 C60 -20 62 -16 62 -10 V-8 H-62 Z" fill="<?= $N ?>"/>
                <rect x="-62" y="-24" width="124" height="5" fill="<?= $R ?>"/><path d="M-52 -40 H-14 V-28 H-52 Z M-8 -40 H16 C22 -40 26 -38 30 -34 L36 -28 H-8 Z" fill="<?= $S ?>"/>
                <g<?= $fx('r:0>-900@0,.62') ?>><circle cx="-36" cy="-6" r="10" fill="#1B2733"/><rect x="-38" y="-14" width="4" height="16" fill="#9AA7B4"/></g>
                <g<?= $fx('r:0>-900@0,.62') ?>><circle cx="36" cy="-6" r="10" fill="#1B2733"/><rect x="34" y="-14" width="4" height="16" fill="#9AA7B4"/></g>
              </g></g></g>
            </g>

            <!-- 10 Accommodation -->
            <g data-scene="9" transform="translate(<?= 9 * $W ?> 0)">
              <rect x="226" y="104" width="148" height="158" fill="#fff" stroke="<?= $N ?>" stroke-width="3"/><rect x="220" y="96" width="160" height="10" fill="<?= $N ?>"/>
              <?php $wi = 0; for ($r = 0; $r < 4; $r++): for ($c = 0; $c < 3; $c++): $wx = 242 + $c * 42; $wy = 118 + $r * 30; ?>
                <rect x="<?= $wx ?>" y="<?= $wy ?>" width="28" height="18" fill="<?= $P ?>"/>
                <?php if (in_array($wi, [1, 3, 5, 7, 8, 10], true)): ?><rect x="<?= $wx ?>" y="<?= $wy ?>" width="28" height="18" fill="<?= $Y ?>"<?= $fx('o:0>1@' . round(.2 + $wi * .05, 2) . ',' . round(.3 + $wi * .05, 2)) ?>/><?php endif; ?>
              <?php $wi++; endfor; endfor; ?>
              <rect x="286" y="232" width="28" height="30" fill="<?= $N ?>"/>
              <g<?= $fx('x:150>0@0,.5') ?>><?= $stu(380) ?><rect x="392" y="236" width="20" height="26" rx="4" fill="<?= $B ?>"/></g>
              <g transform="translate(300 214)"><g<?= $fx('y:20>-50 o:0>1 s:.5>1@.5,.85') ?>><circle cx="-10" r="9" fill="none" stroke="<?= $Y ?>" stroke-width="5"/><path d="M-1 0 H20 M12 0 V8 M18 0 V6" stroke="<?= $Y ?>" stroke-width="5" stroke-linecap="round"/></g></g>
            </g>

            <!-- 11 Continue your study -->
            <g data-scene="10" transform="translate(<?= 10 * $W ?> 0)">
              <rect x="190" y="172" width="220" height="90" fill="#fff" stroke="<?= $N ?>" stroke-width="3"/><path d="M250 172 a50 50 0 0 1 100 0 Z" fill="<?= $B ?>"/><rect x="292" y="112" width="16" height="12" fill="<?= $R ?>"/>
              <?php for ($c = 0; $c < 6; $c++): ?><rect x="<?= 204 + $c * 34 ?>" y="188" width="18" height="26" fill="<?= $P ?>"/><?php endfor; ?><rect x="286" y="226" width="28" height="36" fill="<?= $N ?>"/>
              <?= $stu(110) ?><g transform="translate(150 262)"><use href="#jr-stu2"/></g>
              <?= $stu(470) ?>
              <g transform="translate(470 192)"><g<?= $fx('y:0>-110 r:0>340@.1,.7') ?>><path d="M0 -8 L24 0 L0 8 L-24 0 Z" fill="<?= $N ?>"/><path d="M-12 4 v8 c8 5 16 5 24 0 v-8" fill="<?= $N ?>"/><path d="M24 0 v12" stroke="<?= $Y ?>" stroke-width="2.5"/></g></g>
              <?php foreach ([[430, 80, $R], [520, 70, $Y], [480, 50, $B], [540, 110, $R], [420, 120, $Y]] as $k => [$cx, $cy, $cc]): ?><g transform="translate(<?= $cx ?> <?= $cy ?>)"><g<?= $fx('o:0>1 s:0>1 r:0>' . (120 + $k * 50) . '@.55,.9') ?>><rect x="-5" y="-2.5" width="10" height="5" rx="1" fill="<?= $cc ?>"/></g></g><?php endforeach; ?>
              <g transform="translate(130 150)"><g<?= $fx('o:0>1 s:0>1@.7,.95') ?>><path d="M0 8 C0 -4 -16 -4 -16 6 C-16 14 0 22 0 26 C0 22 16 14 16 6 C16 -4 0 -4 0 8 Z" fill="<?= $R ?>"/></g></g>
            </g>
          </g>
        </svg>
        <div class="jr__over container">
          <div class="jr__head">
            <?php if (($d['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><?= eyebrow_html($d['eyebrow']) ?></p><?php endif; ?>
            <?php if (($d['title'] ?? '') !== ''): ?><h2 class="jr__title"><?= e($d['title']) ?></h2><?php endif; ?>
          </div>
          <div class="jr__cap" aria-live="polite">
            <span class="jr__num"><b data-jr-num>01</b> / <?= sprintf('%02d', $n) ?></span>
            <span class="jr__names"><?php foreach ($steps as $i => $s): ?><span class="jr__name<?= $i === 0 ? ' is-on' : '' ?>" data-jr-name="<?= $i ?>"><?= e($s['title']) ?></span><?php endforeach; ?></span>
          </div>
          <div class="jr__bar" aria-hidden="true"><span></span></div>
          <div class="jr__dots"><?php foreach ($steps as $i => $s): ?><button type="button" class="jr__dot<?= $i === 0 ? ' is-on' : '' ?>" data-jr-go="<?= $i ?>" aria-label="Step <?= $i + 1 ?>: <?= e($s['title']) ?>"></button><?php endforeach; ?></div>
          <?php if ($btn !== ''): ?><div class="jr__btn"><?= $btn ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
