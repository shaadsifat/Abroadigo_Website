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
        <svg class="jr__svg" viewBox="-80 -40 760 420" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Illustrated study journey in <?= $n ?> steps, from the first WhatsApp message to studying in Malaysia">
          <defs>
            <filter id="jr-sh" x="-60%" y="-60%" width="220%" height="240%"><feDropShadow dx="0" dy="8" stdDeviation="9" flood-color="#0B3B6F" flood-opacity=".10"/></filter>
          </defs>
          <g class="jr__world" data-par="1">

            <!-- 1 WhatsApp connect: phone chat -->
            <g data-scene="0">
              <rect x="236" y="40" width="128" height="236" rx="22" class="jr-card"/>
              <rect x="246" y="52" width="108" height="212" rx="14" fill="#F4F7FB"/>
              <rect x="246" y="52" width="108" height="34" rx="14" fill="<?= $N ?>"/><rect x="246" y="72" width="108" height="14" fill="<?= $N ?>"/>
              <circle cx="262" cy="69" r="8" fill="#fff"/><rect x="276" y="64" width="44" height="5" rx="2.5" fill="#fff"/><rect x="276" y="72" width="26" height="4" rx="2" fill="#8DB8E8"/>
              <g<?= $fx('o:0>1 y:10>0@.05,.3') ?>><rect x="254" y="98" width="70" height="26" rx="8" fill="#fff" stroke="#E3ECF6"/><rect x="262" y="106" width="50" height="4" rx="2" class="jr-bar"/><rect x="262" y="114" width="34" height="4" rx="2" class="jr-bar"/></g>
              <g<?= $fx('o:0>1 y:10>0@.3,.55') ?>><rect x="276" y="132" width="70" height="26" rx="8" fill="#DDF7DA"/><rect x="284" y="140" width="50" height="4" rx="2" fill="#8FCF8B"/><rect x="284" y="148" width="30" height="4" rx="2" fill="#B5E0B1"/></g>
              <g<?= $fx('o:0>1 y:10>0@.55,.8') ?>><rect x="254" y="166" width="78" height="34" rx="8" fill="#fff" stroke="#E3ECF6"/><rect x="262" y="174" width="56" height="4" rx="2" class="jr-bar"/><rect x="262" y="182" width="46" height="4" rx="2" class="jr-bar"/><rect x="262" y="190" width="24" height="4" rx="2" fill="<?= $R ?>"/></g>
              <g transform="translate(372 64)"><g<?= $fx('s:0>1 o:0>1@.0,.25') ?>><circle r="20" fill="#25D366" filter="url(#jr-sh)"/><path d="M-8 9 l2 -6 a10 10 0 1 1 4 4 Z" fill="none" stroke="#fff" stroke-width="2.4" stroke-linejoin="round"/></g></g>
              <g transform="translate(210 150)"><g<?= $fx('o:0>1 x:12>0@.6,.9') ?>><rect x="-56" y="-18" width="70" height="36" rx="10" class="jr-card"/><circle cx="-40" cy="0" r="8" fill="#FDE8EA"/><path d="M-44 0 l3 3 l6 -6" class="jr-l" stroke="<?= $R ?>"/><rect x="-28" y="-6" width="34" height="4" rx="2" class="jr-bar"/><rect x="-28" y="2" width="24" height="4" rx="2" class="jr-bar"/></g></g>
            </g>

            <!-- 2 University choice: three cards, one chosen -->
            <g data-scene="1" transform="translate(<?= $W ?> 0)">
              <?php foreach ([[176, '.4'], [300, null], [424, '.4']] as [$cx, $dim]): ?>
                <g<?= $dim ? $fx('o:1>.45@.55,.85') : '' ?>><g transform="translate(<?= $cx ?> 170)"><g<?= $dim ? '' : $fx('y:0>-16 s:1>1.06@.2,.6') ?>>
                  <rect x="-52" y="-74" width="104" height="138" rx="14" class="jr-card"<?= $dim ? '' : ' data-pick' ?>/>
                  <rect x="-52" y="-74" width="104" height="138" rx="14" fill="none" stroke="<?= $R ?>" stroke-width="2.4"<?= $dim ? ' opacity="0"' : $fx('o:0>1@.35,.6') ?>/>
                  <path d="M-22 -18 h44 M-18 -18 v-26 M-6 -18 v-26 M6 -18 v-26 M18 -18 v-26 M-26 -44 h52 l-26 -14 Z" class="jr-l"/>
                  <rect x="-34" y="0" width="68" height="6" rx="3" fill="<?= $N ?>"/><rect x="-34" y="14" width="52" height="5" rx="2.5" class="jr-bar"/><rect x="-34" y="26" width="40" height="5" rx="2.5" class="jr-bar"/>
                  <rect x="-34" y="40" width="30" height="12" rx="6" fill="#F1F6FC"/>
                </g></g></g>
              <?php endforeach; ?>
              <g transform="translate(344 86)"><g<?= $fx('s:0>1 o:0>1@.6,.85') ?>><?= $check(0, 0, 13) ?></g></g>
            </g>

            <!-- 3 Offer letter -->
            <g data-scene="2" transform="translate(<?= 2 * $W ?> 0)">
              <rect x="222" y="168" width="156" height="104" rx="10" class="jr-card"/>
              <g<?= $fx('y:60>0 o:0>1@.05,.55') ?>>
                <rect x="244" y="62" width="112" height="150" rx="8" fill="#fff" stroke="#DCE6F2" stroke-width="1.5" filter="url(#jr-sh)"/>
                <rect x="244" y="62" width="112" height="6" rx="3" fill="<?= $R ?>"/>
                <rect x="258" y="84" width="54" height="7" rx="3.5" fill="<?= $N ?>"/><rect x="258" y="100" width="84" height="4" rx="2" class="jr-bar"/><rect x="258" y="110" width="76" height="4" rx="2" class="jr-bar"/><rect x="258" y="120" width="80" height="4" rx="2" class="jr-bar"/><rect x="258" y="130" width="50" height="4" rx="2" class="jr-bar"/>
                <path d="M258 158 c10 -10 18 8 28 -2" class="jr-l" stroke-width="1.8"/>
              </g>
              <path d="M222 182 L300 232 L378 182" fill="none" stroke="#DCE6F2" stroke-width="2"/>
              <rect x="222" y="196" width="156" height="76" rx="10" fill="#fff"/><path d="M222 272 L300 222 L378 272" fill="none" stroke="#E7EEF7" stroke-width="2"/>
              <g transform="translate(340 170)"><g<?= $fx('s:1.6>1 o:0>1@.55,.75') ?>><circle r="18" fill="#fff" stroke="<?= $R ?>" stroke-width="2.4"/><circle r="12" fill="#FDE8EA"/><path d="M-5 0 l3.5 3.5 l7 -7" class="jr-l" stroke="<?= $R ?>"/></g></g>
            </g>

            <!-- 4 Visa application: checklist -->
            <g data-scene="3" transform="translate(<?= 3 * $W ?> 0)">
              <rect x="196" y="56" width="208" height="210" rx="16" class="jr-card"/>
              <rect x="216" y="76" width="70" height="7" rx="3.5" fill="<?= $N ?>"/><rect x="216" y="90" width="110" height="4" rx="2" class="jr-bar"/>
              <?php foreach ([0, 1, 2, 3] as $r): $yy = 116 + $r * 30; $a = round(.1 + $r * .17, 2); ?>
                <rect x="216" y="<?= $yy ?>" width="18" height="18" rx="5" fill="#fff" stroke="#C9D7E8" stroke-width="1.6"/>
                <g transform="translate(225 <?= $yy + 9 ?>)"><g<?= $fx('s:0>1 o:0>1@' . $a . ',' . ($a + .12)) ?>><rect x="-9" y="-9" width="18" height="18" rx="5" fill="#25B25A"/><path d="M-4 0 l3 3 l5 -6" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g></g>
                <rect x="244" y="<?= $yy + 3 ?>" width="<?= [92, 70, 104, 80][$r] ?>" height="5" rx="2.5" fill="<?= $N ?>" opacity=".85"/><rect x="244" y="<?= $yy + 12 ?>" width="<?= [60, 84, 52, 66][$r] ?>" height="4" rx="2" class="jr-bar"/>
              <?php endforeach; ?>
              <rect x="216" y="240" width="168" height="6" rx="3" fill="#EEF3F9"/>
              <rect x="216" y="240" width="168" height="6" rx="3" fill="<?= $R ?>" data-o="0% 50%"<?= $fx('sx:0>1@.1,.85') ?>/>
            </g>

            <!-- 5 Embassy visit: building + appointment -->
            <g data-scene="4" transform="translate(<?= 4 * $W ?> 0)">
              <g class="jr-l"><path d="M170 112 L260 70 L350 112 Z"/><path d="M178 112 h164 M178 120 h164"/><path d="M196 124 v92 M226 124 v92 M294 124 v92 M324 124 v92"/><path d="M170 224 h180 M162 236 h196"/><path d="M248 216 v-46 a12 12 0 0 1 24 0 v46"/></g>
              <path d="M370 236 V60" class="jr-l"/>
              <g transform="translate(372 62)"><g<?= $fx('y:110>0@0,.5') ?>><rect width="40" height="24" rx="2" fill="#fff" stroke="#DCE6F2"/><?php for ($st = 0; $st < 6; $st++): ?><rect y="<?= $st * 4 ?>" width="40" height="2" fill="<?= $R ?>"/><?php endfor; ?><rect width="18" height="13" fill="<?= $N ?>"/><circle cx="8" cy="6.5" r="3.6" fill="<?= $Y ?>"/></g></g>
              <g transform="translate(440 170)"><g<?= $fx('o:0>1 x:20>0@.35,.75') ?>>
                <rect x="-50" y="-52" width="100" height="104" rx="14" class="jr-card"/><rect x="-50" y="-52" width="100" height="24" rx="14" fill="<?= $R ?>"/><rect x="-50" y="-36" width="100" height="8" fill="<?= $R ?>"/>
                <?php for ($r = 0; $r < 3; $r++): for ($c = 0; $c < 5; $c++): ?><circle cx="<?= -32 + $c * 16 ?>" cy="<?= -12 + $r * 18 ?>" r="<?= ($r === 1 && $c === 2) ? 7 : 2.4 ?>" fill="<?= ($r === 1 && $c === 2) ? $N : '#C9D7E8' ?>"/><?php endfor; endfor; ?>
              </g></g>
            </g>

            <!-- 6 Visa received: passport + approval stamp -->
            <g data-scene="5" transform="translate(<?= 5 * $W ?> 0)">
              <rect x="170" y="82" width="104" height="146" rx="10" fill="<?= $N ?>" filter="url(#jr-sh)"/><circle cx="222" cy="140" r="20" fill="none" stroke="<?= $Y ?>" stroke-width="2"/><circle cx="222" cy="140" r="9" fill="none" stroke="<?= $Y ?>" stroke-width="2"/><rect x="198" y="190" width="48" height="5" rx="2.5" fill="<?= $Y ?>"/>
              <rect x="294" y="72" width="140" height="166" rx="12" class="jr-card"/>
              <rect x="312" y="92" width="34" height="42" rx="5" fill="#E3ECF6"/><rect x="356" y="96" width="60" height="6" rx="3" fill="<?= $N ?>"/><rect x="356" y="110" width="50" height="4" rx="2" class="jr-bar"/><rect x="356" y="120" width="40" height="4" rx="2" class="jr-bar"/>
              <rect x="312" y="150" width="104" height="4" rx="2" class="jr-bar"/><rect x="312" y="160" width="84" height="4" rx="2" class="jr-bar"/>
              <g transform="translate(372 198) rotate(-10)"><g<?= $fx('s:1.7>1 o:0>1@.25,.5') ?>><rect x="-50" y="-16" width="100" height="32" rx="6" fill="rgb(255 255 255 / .6)" stroke="<?= $R ?>" stroke-width="2.4"/><text x="0" y="4.5" text-anchor="middle" font-size="12" font-weight="800" letter-spacing="1.6" fill="<?= $R ?>" font-family="Arial, sans-serif" textLength="80" lengthAdjust="spacingAndGlyphs">APPROVED</text></g></g>
            </g>

            <!-- 7 Course payment -->
            <g data-scene="6" transform="translate(<?= 6 * $W ?> 0)">
              <g transform="translate(212 150) rotate(-6)"><rect x="-70" y="-44" width="140" height="88" rx="12" fill="<?= $N ?>" filter="url(#jr-sh)"/><rect x="-54" y="-20" width="22" height="16" rx="3" fill="<?= $Y ?>"/><rect x="-54" y="14" width="70" height="5" rx="2.5" fill="#8DB8E8"/><circle cx="42" cy="-26" r="8" fill="<?= $R ?>" opacity=".9"/><circle cx="52" cy="-26" r="8" fill="<?= $Y ?>" opacity=".8"/></g>
              <path d="M290 150 h60" class="jr-l" stroke-dasharray="3 6"/>
              <g transform="translate(290 150)"><g<?= $fx('x:0>56 o:0>1@.05,.45') ?>><path d="M0 -6 l8 6 l-8 6" class="jr-l" stroke="<?= $R ?>"/></g></g>
              <g transform="translate(418 154)"><g<?= $fx('y:30>0 o:0>1@.3,.7') ?>>
                <path d="M-52 -70 h104 v128 l-13 -8 l-13 8 l-13 -8 l-13 8 l-13 -8 l-13 8 l-13 -8 l-13 8 Z" fill="#fff" stroke="#DCE6F2" stroke-width="1.5" filter="url(#jr-sh)"/>
                <rect x="-36" y="-52" width="50" height="6" rx="3" fill="<?= $N ?>"/><rect x="-36" y="-36" width="72" height="4" rx="2" class="jr-bar"/><rect x="-36" y="-26" width="60" height="4" rx="2" class="jr-bar"/><rect x="-36" y="-6" width="72" height="1.5" fill="#E3ECF6"/>
                <rect x="-36" y="4" width="36" height="6" rx="3" fill="<?= $N ?>"/>
              </g></g>
              <g transform="translate(456 92)"><g<?= $fx('s:0>1 o:0>1@.7,.95') ?>><?= $check(0, 0, 13) ?></g></g>
            </g>

            <!-- 8 Fly to Malaysia: route arc -->
            <g data-scene="7" transform="translate(<?= 7 * $W ?> 0)">
              <path d="M150 220 Q 300 40 450 220" fill="none" stroke="#DCE6F2" stroke-width="2" stroke-dasharray="4 7"/>
              <g transform="translate(150 220)"><circle r="7" fill="<?= $N ?>"/><text y="28" text-anchor="middle" font-size="13" font-weight="800" fill="<?= $N ?>" font-family="system-ui, sans-serif" letter-spacing="1">DAC</text></g>
              <g transform="translate(450 220)"><circle r="12" fill="#FDE8EA"<?= $fx('s:0>1.6 o:0>1@.8,1') ?>/><circle r="7" fill="<?= $R ?>"/><text y="28" text-anchor="middle" font-size="13" font-weight="800" fill="<?= $R ?>" font-family="system-ui, sans-serif" letter-spacing="1">KUL</text></g>
              <g transform="translate(150 220)"><g<?= $fx('x:0>300@0,.9') ?>><g<?= $fx('y:0>-90@0,.45') ?>><g<?= $fx('y:0>90@.45,.9') ?>><g<?= $fx('r:-50>50@0,.9') ?>>
                <circle r="18" fill="#fff" filter="url(#jr-sh)"/>
                <g fill="<?= $N ?>"><path d="M-12 -2.2 H9 C12.5 -2.2 14 -1 14 0 C14 1 12.5 2.2 9 2.2 H-12 Z"/><path d="M-2 -2 L-8 -13 H-4.5 L5 -2 Z M-2 2 L-8 13 H-4.5 L5 2 Z"/><path d="M-10 -2 L-13.5 -7.5 H-11 L-6.5 -2 Z M-10 2 L-13.5 7.5 H-11 L-6.5 2 Z"/></g>
              </g></g></g></g></g>
            </g>

            <!-- 9 Airport pickup: route map -->
            <g data-scene="8" transform="translate(<?= 8 * $W ?> 0)">
              <rect x="170" y="60" width="260" height="200" rx="16" class="jr-card"/>
              <g stroke="#EEF3F9" stroke-width="10" fill="none" stroke-linecap="round"><path d="M180 120 H420 M180 200 H420 M240 70 V250 M360 70 V250"/></g>
              <path d="M200 228 H240 V120 H360 V92" fill="none" stroke="#DCE6F2" stroke-width="3" stroke-dasharray="2 7" stroke-linecap="round"/>
              <g transform="translate(200 228)"><circle r="6" fill="<?= $N ?>"/></g>
              <g transform="translate(360 88)"><g<?= $fx('y:-40>0 o:0>1@.6,.85') ?>><path d="M0 14 C-8 4 -12 -1 -12 -8 a12 12 0 0 1 24 0 C12 -1 8 4 0 14 Z" fill="<?= $R ?>"/><circle cy="-8" r="4.5" fill="#fff"/></g></g>
              <g transform="translate(200 228)"><g<?= $fx('x:0>40@0,.15') ?>><g<?= $fx('y:0>-108@.15,.45') ?>><g<?= $fx('x:0>120@.45,.75') ?>><g<?= $fx('r:0>-90@.13,.17') ?>>
                <rect x="-13" y="-8" width="26" height="16" rx="5" fill="<?= $N ?>"/><rect x="-6" y="-5" width="10" height="10" rx="2" fill="#8DB8E8"/>
              </g></g></g></g></g>
            </g>

            <!-- 10 Accommodation -->
            <g data-scene="9" transform="translate(<?= 9 * $W ?> 0)">
              <rect x="220" y="64" width="128" height="200" rx="10" class="jr-card"/>
              <?php $wi = 0; for ($r = 0; $r < 5; $r++): for ($c = 0; $c < 3; $c++): $wx = 238 + $c * 34; $wy = 82 + $r * 30; ?>
                <rect x="<?= $wx ?>" y="<?= $wy ?>" width="22" height="16" rx="3" fill="#EEF3F9"/>
                <?php if (in_array($wi, [1, 3, 5, 7, 9, 10, 13], true)): ?><rect x="<?= $wx ?>" y="<?= $wy ?>" width="22" height="16" rx="3" fill="#FFE3A3"<?= $fx('o:0>1@' . round(.1 + $wi * .04, 2) . ',' . round(.2 + $wi * .04, 2)) ?>/><?php endif; ?>
              <?php $wi++; endfor; endfor; ?>
              <rect x="272" y="236" width="24" height="28" rx="3" fill="<?= $N ?>"/>
              <g transform="translate(400 170)"><g<?= $fx('o:0>1 x:20>0@.45,.8') ?>>
                <rect x="-38" y="-48" width="76" height="96" rx="14" class="jr-card"/>
                <circle cx="0" cy="-12" r="16" fill="#FFF3D6"/><circle cx="-5" cy="-12" r="6" fill="none" stroke="#D99A1E" stroke-width="2.6"/><path d="M1 -12 H12 M8 -12 V-7 M12 -12 V-8" stroke="#D99A1E" stroke-width="2.6" stroke-linecap="round"/>
                <rect x="-22" y="16" width="44" height="5" rx="2.5" fill="<?= $N ?>"/><rect x="-16" y="27" width="32" height="4" rx="2" class="jr-bar"/>
              </g></g>
            </g>

            <!-- 11 Continue your study -->
            <g data-scene="10" transform="translate(<?= 10 * $W ?> 0)">
              <circle cx="300" cy="160" r="74" fill="#F4F7FB"/>
              <g transform="translate(300 150)"><g<?= $fx('y:16>0 o:0>1@0,.4') ?>><path d="M0 -26 L52 -6 L0 14 L-52 -6 Z" fill="<?= $N ?>"/><path d="M-30 4 v18 c18 12 42 12 60 0 v-18" fill="<?= $N ?>"/><path d="M52 -6 v24" stroke="<?= $R ?>" stroke-width="3" stroke-linecap="round"/><circle cx="52" cy="22" r="4.5" fill="<?= $R ?>"/></g></g>
              <?php foreach ([[196, 96, 'message-circle'], [404, 96, 'file'], [196, 228, 'home'], [404, 228, 'heart']] as $k => [$cx, $cy, $ic]): $a = round(.3 + $k * .14, 2); ?>
                <g transform="translate(<?= $cx ?> <?= $cy ?>)"><g<?= $fx('s:.4>1 o:0>1@' . $a . ',' . ($a + .2)) ?>>
                  <circle r="24" class="jr-card"/>
                  <?php if ($ic === 'message-circle'): ?><path d="M-8 8 l2 -5 a9 9 0 1 1 3 3 Z" class="jr-l"/>
                  <?php elseif ($ic === 'file'): ?><path d="M-6 -9 h8 l5 5 v13 h-13 Z M2 -9 v5 h5" class="jr-l"/>
                  <?php elseif ($ic === 'home'): ?><path d="M-9 0 l9 -8 l9 8 v9 h-18 Z" class="jr-l"/>
                  <?php else: ?><path d="M0 7 C-10 0 -10 -8 -4 -8 C-2 -8 0 -6 0 -4 C0 -6 2 -8 4 -8 C10 -8 10 0 0 7 Z" fill="<?= $R ?>"/><?php endif; ?>
                </g></g>
              <?php endforeach; ?>
              <path d="M220 104 L262 132 M380 104 L338 132 M220 220 L262 186 M380 220 L338 186" stroke="#DCE6F2" stroke-width="1.6" stroke-dasharray="3 5"/>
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
