<?php
/** S7 Your study journey: a picture story. One wide illustrated strip, one scene per process step.
 *  Desktop: text on the left, the illustration on the right; the section pins under the sticky header and
 *  scroll alone drives the camera and every small action. Phones: swipe slider that moves on by itself.
 *  The illustrations and the friendly step lines are fixed (no admin UI by request); the small label above
 *  each line is the step title from Process Steps. */
use App\Core\DB;
use App\Services\Sections;

$steps = DB::all('SELECT title, short_text FROM process_steps WHERE is_visible = 1 ORDER BY sort_order, id');
if (!$steps) { return; }
$n = count($steps);
$btn = Sections::button($d['button'] ?? null);
$W = 480;
// data-fx: "prop:from>to@a,b" (x, y = px; r = deg; s = scale; sx = x-scale; o = opacity; range inside the scene's action)
$fx = static fn (string $spec) => ' data-fx="' . e($spec) . '"';
$N = '#0B3B6F'; $R = '#DC0D1D'; $Y = '#F5B83D'; $G = '#25B25A';
$check = static fn (float $x, float $y, float $r = 12) => sprintf('<circle cx="%s" cy="%s" r="%s" fill="#25B25A"/><path d="M%s %s l%s %s l%s %s" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>',
    $x, $y, $r, $x - $r * .42, $y, $r * .32, $r * .34, $r * .58, -$r * .66);
$t = static fn (float $x, float $y, string $s, float $size = 10, string $cls = 'jr-t', string $extra = '') => sprintf('<text x="%s" y="%s" font-size="%s" class="%s"%s>%s</text>', $x, $y, $size, $cls, $extra, e($s));
$chip = static fn (float $x, float $y, string $s, string $cls = '') => sprintf('<g transform="translate(%s %s)"><rect width="%s" height="15" rx="7.5" class="jr-chip%s"/><text x="%s" y="10.4" font-size="7.6" class="jr-chip-t%s">%s</text></g>',
    $x, $y, round(strlen($s) * 4.6 + 14), $cls, round((strlen($s) * 4.6 + 14) / 2, 1), $cls, e($s));

// Friendly lines for each step (fixed). Falls back to the step's own short text if steps are added later.
$copy = [
    ['It starts with a hello', 'Message us on WhatsApp. Share your results, goals and budget, and a counsellor books your free session.'],
    ['We help you choose', 'We shortlist universities and programmes in Malaysia that fit you. You make the final choice.'],
    ['Your offer letter arrives', 'We guide your application and documents until the university says yes.'],
    ['Visa papers, sorted', 'We help you prepare your Student Pass documents step by step, so nothing is missed.'],
    ['Ready for the High Commission', 'We prepare you for the step in Dhaka: documents, appointment and what to expect.'],
    ['Your visa is approved', 'We check every detail with you and plan what comes next.'],
    ['Pay the right way', 'We explain the university\'s payment instructions, so you pay directly and correctly.'],
    ['Off to Malaysia', 'A pre-departure briefing on packing, travel documents and your first week.'],
    ['Someone is waiting for you', 'We meet you at the airport and take you to your accommodation or campus.'],
    ['A place to call home', 'Help finding, shortlisting and moving into a place near your campus.'],
    ['We stay with you', 'University issues, documents, lifestyle help and new opportunities. We are still here.'],
];
// Small campus drawing for the university cards (centre x, ground y).
$campus = static fn (string $flag) => '<rect x="-48" y="-74" width="96" height="62" rx="8" fill="#EAF2FB"/>'
    . '<circle cx="-34" cy="-24" r="9" fill="#BFE0C2"/><circle cx="36" cy="-26" r="11" fill="#BFE0C2"/>'
    . '<path d="M-30 -14 V-40 H30 V-14" fill="#fff" stroke="#0B3B6F" stroke-width="1.6"/>'
    . '<path d="M-34 -40 L0 -56 L34 -40 Z" fill="#0B3B6F"/>'
    . '<path d="M-21 -36 V-16 M-11 -36 V-16 M11 -36 V-16 M21 -36 V-16" stroke="#0B3B6F" stroke-width="1.6"/>'
    . '<path d="M-5 -14 V-24 a5 5 0 0 1 10 0 V-14" fill="#DCE8F6" stroke="#0B3B6F" stroke-width="1.4"/>'
    . '<path d="M0 -56 V-68" stroke="#0B3B6F" stroke-width="1.4"/><rect x="0" y="-68" width="10" height="6" fill="' . $flag . '"/>'
    . '<rect x="-48" y="-14" width="96" height="2" fill="#C9D7E8"/>';
?>
<?= $this->partial('site/sections/_open', ['extra' => 'jr-sec']) ?>
  <div class="jr" data-js="<?= e(asset('js/journey.js')) ?>" style="--n:<?= $n ?>">
    <div class="jr__pin">
      <div class="jr__stage">
        <div class="jr__glow" aria-hidden="true"></div>
        <svg class="jr__svg" viewBox="125 20 350 280" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Illustrated study journey in <?= $n ?> steps, from the first WhatsApp message to studying in Malaysia">
          <defs>
            <filter id="jr-sh" x="-60%" y="-60%" width="220%" height="240%"><feDropShadow dx="0" dy="8" stdDeviation="9" flood-color="#0B3B6F" flood-opacity=".11"/></filter>
          </defs>
          <g class="jr__world" data-par="1">

            <!-- 1 WhatsApp: a real-looking chat -->
            <g data-scene="0">
              <rect x="222" y="28" width="156" height="266" rx="26" fill="#0B3B6F" filter="url(#jr-sh)"/>
              <rect x="229" y="35" width="142" height="252" rx="20" fill="#EFF3F8"/>
              <path d="M229 55 a20 20 0 0 1 20 -20 h102 a20 20 0 0 1 20 20 v28 h-142 Z" fill="#075E54"/>
              <circle cx="252" cy="62" r="11" fill="#fff"/><?= $t(252, 66, 'A', 11, 'jr-t', ' text-anchor="middle"') ?>
              <?= $t(270, 60, 'Abroadigo', 10.5, 'jr-t jr-w') ?><?= $t(270, 72, 'online', 8, 'jr-s jr-g') ?>
              <g<?= $fx('o:0>1 y:10>0@.02,.25') ?>><rect x="276" y="94" width="88" height="34" rx="9" fill="#DCF8C6"/><?= $t(284, 108, 'Hi! I want to study', 8.4, 'jr-s jr-d') ?><?= $t(284, 120, 'in Malaysia.', 8.4, 'jr-s jr-d') ?></g>
              <g<?= $fx('o:0>1 y:10>0@.25,.48') ?>><rect x="236" y="136" width="98" height="34" rx="9" fill="#fff"/><?= $t(244, 150, 'Great! Let\'s find', 8.4, 'jr-s jr-d') ?><?= $t(244, 162, 'the right university.', 8.4, 'jr-s jr-d') ?></g>
              <g<?= $fx('o:0>1 y:10>0@.45,.65') ?>><rect x="304" y="178" width="60" height="22" rx="9" fill="#DCF8C6"/><?= $t(312, 192, 'Thank you!', 8.4, 'jr-s jr-d') ?></g>
              <g<?= $fx('o:0>1 y:10>0@.62,.85') ?>><rect x="236" y="208" width="108" height="34" rx="9" fill="#fff" stroke="#F3C5C9"/><?= $check(252, 225, 8) ?><?= $t(266, 222, 'Free session', 8.6, 'jr-t') ?><?= $t(266, 233, 'booked', 8, 'jr-s') ?></g>
              <rect x="236" y="256" width="104" height="22" rx="11" fill="#fff"/><?= $t(248, 270, 'Message', 8, 'jr-s jr-m') ?><circle cx="355" cy="267" r="11" fill="#25D366"/><path d="M351 267 h8 M356 263.5 l3.5 3.5 l-3.5 3.5" stroke="#fff" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
              <g transform="translate(384 48)"><g<?= $fx('s:0>1 o:0>1@0,.2') ?>><circle r="19" fill="#25D366" filter="url(#jr-sh)"/><path d="M-7.5 8.5 l1.8 -5.6 a9.5 9.5 0 1 1 3.8 3.8 Z" fill="none" stroke="#fff" stroke-width="2.2" stroke-linejoin="round"/></g></g>
            </g>

            <!-- 2 Choosing a university: three campus cards, one picked -->
            <g data-scene="1" transform="translate(<?= $W ?> 0)">
              <?php foreach ([[178, ['Business', 'IT'], false], [300, ['Engineering', 'Design'], true], [422, ['Hospitality', 'Research'], false]] as [$cx, $tags, $pick]): ?>
                <g<?= $pick ? '' : $fx('o:1>.5@.55,.85') ?>><g transform="translate(<?= $cx ?> 172)"><g<?= $pick ? $fx('y:0>-14 s:1>1.05@.2,.55') : '' ?>>
                  <rect x="-56" y="-82" width="112" height="152" rx="14" class="jr-card"/>
                  <?= $campus($pick ? $R : '#8DB8E8') ?>
                  <?= $t(-46, 8, 'University', 10.5) ?><?= $t(-46, 20, 'Malaysia', 8, 'jr-s') ?>
                  <?= $chip(-46, 32, $tags[0]) ?><?= $chip(-46, 51, $tags[1]) ?>
                  <?php if ($pick): ?>
                    <rect x="-56" y="-82" width="112" height="152" rx="14" fill="none" stroke="<?= $R ?>" stroke-width="2.4"<?= $fx('o:0>1@.3,.55') ?>/>
                    <g<?= $fx('o:0>1 y:6>0@.45,.7') ?>><rect x="-26" y="-94" width="52" height="18" rx="9" fill="<?= $R ?>"/><?= $t(0, -82, 'Best fit', 8.6, 'jr-t jr-w', ' text-anchor="middle"') ?></g>
                  <?php endif; ?>
                </g></g></g>
              <?php endforeach; ?>
              <g transform="translate(352 84)"><g<?= $fx('s:0>1 o:0>1@.6,.85') ?>><?= $check(0, 0, 12) ?></g></g>
            </g>

            <!-- 3 Offer letter -->
            <g data-scene="2" transform="translate(<?= 2 * $W ?> 0)">
              <rect x="212" y="176" width="176" height="108" rx="10" fill="#E9EFF7"/>
              <g<?= $fx('y:70>0 o:0>1@.05,.55') ?>>
                <rect x="232" y="44" width="136" height="196" rx="8" fill="#fff" stroke="#DCE6F2" stroke-width="1.5" filter="url(#jr-sh)"/>
                <rect x="232" y="44" width="136" height="6" rx="3" fill="<?= $R ?>"/>
                <circle cx="300" cy="70" r="10" fill="<?= $N ?>"/><path d="M300 64 l9 4 l-9 4 l-9 -4 Z" fill="#fff"/>
                <?= $t(300, 98, 'OFFER LETTER', 11, 'jr-t', ' text-anchor="middle" letter-spacing="1.4"') ?>
                <?= $t(246, 118, 'Dear student,', 8.4, 'jr-s jr-d') ?>
                <?= $t(246, 132, 'Congratulations! You have', 8.4, 'jr-s') ?><?= $t(246, 144, 'been offered a place.', 8.4, 'jr-s') ?>
                <rect x="246" y="156" width="96" height="4" rx="2" class="jr-bar"/><rect x="246" y="166" width="80" height="4" rx="2" class="jr-bar"/>
                <path d="M248 198 c8 -10 14 6 22 -2 s10 -6 16 2" class="jr-l" stroke-width="1.6"/><?= $t(246, 214, 'Admissions Office', 7.6, 'jr-s') ?>
              </g>
              <path d="M212 284 L300 226 L388 284" fill="#F3F6FA" stroke="#DCE6F2" stroke-width="1.5"/>
              <path d="M212 190 V284 H388 V190" fill="none" stroke="#DCE6F2" stroke-width="1.5"/>
              <g transform="translate(350 206)"><g<?= $fx('s:1.6>1 o:0>1@.55,.75') ?>><circle r="17" fill="#fff" stroke="<?= $R ?>" stroke-width="2.2"/><circle r="11" fill="#FDE8EA"/><path d="M-5 0 l3.5 3.5 l7 -7" class="jr-l" stroke="<?= $R ?>"/></g></g>
            </g>

            <!-- 4 Visa application: documents checklist -->
            <g data-scene="3" transform="translate(<?= 3 * $W ?> 0)">
              <rect x="186" y="40" width="228" height="246" rx="16" class="jr-card"/>
              <rect x="206" y="60" width="30" height="30" rx="8" fill="#EAF2FB"/><path d="M215 68 h8 l5 5 v10 h-13 Z" fill="none" stroke="<?= $N ?>" stroke-width="1.6" stroke-linejoin="round"/>
              <?= $t(246, 73, 'Student Pass', 12.5) ?><?= $t(246, 87, 'Documents checklist', 8.4, 'jr-s') ?>
              <?php foreach (['Passport', 'Offer letter', 'Academic papers', 'Passport photos'] as $r => $lab): $yy = 106 + $r * 34; $a = round(.08 + $r * .17, 2); ?>
                <rect x="206" y="<?= $yy ?>" width="188" height="26" rx="8" fill="#F6F9FC"/>
                <rect x="214" y="<?= $yy + 5 ?>" width="16" height="16" rx="5" fill="#fff" stroke="#C9D7E8" stroke-width="1.5"/>
                <g transform="translate(222 <?= $yy + 13 ?>)"><g<?= $fx('s:0>1 o:0>1@' . $a . ',' . ($a + .12)) ?>><rect x="-8" y="-8" width="16" height="16" rx="5" fill="<?= $G ?>"/><path d="M-3.6 0 l2.6 2.6 l4.6 -5.2" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g></g>
                <?= $t(240, $yy + 17, $lab, 9.4, 'jr-t jr-d') ?>
              <?php endforeach; ?>
              <rect x="206" y="250" width="188" height="6" rx="3" fill="#EEF3F9"/>
              <rect x="206" y="250" width="188" height="6" rx="3" fill="<?= $G ?>" data-o="0% 50%"<?= $fx('sx:0>1@.08,.8') ?>/>
              <g<?= $fx('o:0>1@.78,.95') ?>><?= $t(206, 274, 'Ready to submit', 8.6, 'jr-t jr-gd') ?></g>
            </g>

            <!-- 5 High Commission visit -->
            <g data-scene="4" transform="translate(<?= 4 * $W ?> 0)">
              <path d="M140 112 L224 72 L308 112 Z" fill="<?= $N ?>"/>
              <rect x="152" y="114" width="144" height="20" rx="2" fill="#fff" stroke="<?= $N ?>" stroke-width="1.6"/>
              <?= $t(224, 127.5, 'HIGH COMMISSION', 8, 'jr-t', ' text-anchor="middle" letter-spacing="1"') ?>
              <path d="M164 140 V230 M190 140 V230 M258 140 V230 M284 140 V230" stroke="<?= $N ?>" stroke-width="5" stroke-linecap="round"/>
              <path d="M212 230 V184 a12 12 0 0 1 24 0 V230" fill="#EAF2FB" stroke="<?= $N ?>" stroke-width="1.8"/>
              <rect x="146" y="230" width="156" height="8" rx="2" fill="<?= $N ?>"/><rect x="136" y="240" width="176" height="8" rx="2" fill="#C9D7E8"/>
              <path d="M322 248 V70" stroke="<?= $N ?>" stroke-width="2.2" stroke-linecap="round"/>
              <g transform="translate(324 72)"><g<?= $fx('y:90>0@0,.45') ?>><rect width="36" height="22" rx="1.5" fill="#fff" stroke="#DCE6F2"/><?php for ($st = 0; $st < 6; $st++): ?><rect y="<?= $st * 3.67 ?>" width="36" height="1.84" fill="<?= $R ?>"/><?php endfor; ?><rect width="16" height="12" fill="<?= $N ?>"/><circle cx="7.5" cy="6" r="3.3" fill="<?= $Y ?>"/></g></g>
              <g transform="translate(410 172)"><g<?= $fx('o:0>1 x:16>0@.35,.7') ?>>
                <rect x="-56" y="-62" width="112" height="128" rx="14" class="jr-card"/>
                <path d="M-56 -48 a14 14 0 0 1 14 -14 h84 a14 14 0 0 1 14 14 v12 h-112 Z" fill="<?= $R ?>"/>
                <?= $t(0, -44, 'Appointment', 9.4, 'jr-t jr-w', ' text-anchor="middle"') ?>
                <?php for ($r = 0; $r < 3; $r++): for ($c = 0; $c < 6; $c++): $on = $r === 1 && $c === 3; ?><circle cx="<?= -40 + $c * 16 ?>" cy="<?= -20 + $r * 16 ?>" r="<?= $on ? 6.5 : 2.2 ?>" fill="<?= $on ? $N : '#C9D7E8' ?>"/><?php endfor; endfor; ?>
                <?= $t(-40, 34, 'Dhaka', 9, 'jr-t') ?>
                <g<?= $fx('o:0>1@.7,.9') ?>><?= $chip(-40, 42, 'Confirmed', ' jr-chip--g') ?></g>
              </g></g>
            </g>

            <!-- 6 Visa received: passport + Student Pass page with stamp -->
            <g data-scene="5" transform="translate(<?= 5 * $W ?> 0)">
              <rect x="152" y="74" width="112" height="160" rx="10" fill="<?= $N ?>" filter="url(#jr-sh)"/>
              <?= $t(208, 104, 'PASSPORT', 10, 'jr-t jr-y', ' text-anchor="middle" letter-spacing="2"') ?>
              <circle cx="208" cy="152" r="22" fill="none" stroke="<?= $Y ?>" stroke-width="1.8"/><path d="M186 152 h44 M208 130 c-12 12 -12 32 0 44 M208 130 c12 12 12 32 0 44" fill="none" stroke="<?= $Y ?>" stroke-width="1.4"/>
              <rect x="284" y="64" width="160" height="180" rx="12" class="jr-card"/>
              <?= $t(300, 88, 'STUDENT PASS', 10, 'jr-t', ' letter-spacing="1.2"') ?><?= $t(300, 100, 'Malaysia', 8, 'jr-s') ?>
              <rect x="300" y="112" width="36" height="44" rx="5" fill="#E3ECF6"/><circle cx="318" cy="128" r="7" fill="#C9D7E8"/><path d="M306 154 a12 10 0 0 1 24 0" fill="#C9D7E8"/>
              <rect x="346" y="116" width="80" height="5" rx="2.5" fill="<?= $N ?>"/><rect x="346" y="128" width="64" height="4" rx="2" class="jr-bar"/><rect x="346" y="138" width="72" height="4" rx="2" class="jr-bar"/><rect x="346" y="148" width="50" height="4" rx="2" class="jr-bar"/>
              <g transform="translate(364 204) rotate(-9)"><g<?= $fx('s:1.7>1 o:0>1@.25,.5') ?>><rect x="-52" y="-17" width="104" height="34" rx="6" fill="rgb(255 255 255 / .7)" stroke="<?= $R ?>" stroke-width="2.4"/><text x="0" y="5" text-anchor="middle" font-size="13" font-weight="800" fill="<?= $R ?>" font-family="Arial, sans-serif" textLength="84" lengthAdjust="spacingAndGlyphs">APPROVED</text></g></g>
            </g>

            <!-- 7 Course payment: card + receipt -->
            <g data-scene="6" transform="translate(<?= 6 * $W ?> 0)">
              <g transform="translate(212 150) rotate(-6)"><rect x="-66" y="-42" width="132" height="84" rx="12" fill="<?= $N ?>" filter="url(#jr-sh)"/><rect x="-50" y="-20" width="20" height="15" rx="3" fill="<?= $Y ?>"/><rect x="-50" y="12" width="60" height="5" rx="2.5" fill="#8DB8E8"/><rect x="-50" y="22" width="36" height="4" rx="2" fill="#5D86B5"/><circle cx="38" cy="-24" r="8" fill="<?= $R ?>" opacity=".9"/><circle cx="48" cy="-24" r="8" fill="<?= $Y ?>" opacity=".85"/></g>
              <path d="M286 150 h40" stroke="#C9D7E8" stroke-width="2" stroke-dasharray="3 6" stroke-linecap="round"/>
              <g transform="translate(286 150)"><g<?= $fx('x:0>36 o:0>1@.05,.4') ?>><path d="M0 -6 l8 6 l-8 6" class="jr-l" stroke="<?= $R ?>"/></g></g>
              <g transform="translate(392 156)"><g<?= $fx('y:30>0 o:0>1@.25,.65') ?>>
                <path d="M-56 -92 h112 v176 l-14 -8 l-14 8 l-14 -8 l-14 8 l-14 -8 l-14 8 l-14 -8 l-14 8 Z" fill="#fff" stroke="#DCE6F2" stroke-width="1.5" filter="url(#jr-sh)"/>
                <?= $t(-42, -68, 'Receipt', 12) ?><?= $t(-42, -55, 'Paid to the university', 7, 'jr-s') ?>
                <rect x="-42" y="-44" width="84" height="1.4" fill="#E3ECF6"/>
                <?= $t(-42, -28, 'Tuition fee', 8.6, 'jr-s jr-d') ?><rect x="18" y="-34" width="24" height="5" rx="2.5" class="jr-bar"/>
                <?= $t(-42, -12, 'Reference', 8.6, 'jr-s jr-d') ?><rect x="10" y="-18" width="32" height="5" rx="2.5" class="jr-bar"/>
                <rect x="-42" y="0" width="84" height="1.4" fill="#E3ECF6"/>
                <g<?= $fx('s:1.5>1 o:0>1@.65,.85') ?>><rect x="-30" y="16" width="60" height="22" rx="11" fill="#E4F6EA"/><?= $t(0, 31, 'PAID', 10, 'jr-t jr-gd', ' text-anchor="middle" letter-spacing="1.5"') ?></g>
              </g></g>
            </g>

            <!-- 8 Flight: Dhaka to Kuala Lumpur + boarding pass -->
            <g data-scene="7" transform="translate(<?= 7 * $W ?> 0)">
              <path d="M170 176 Q 300 20 430 176" fill="none" stroke="#C9D7E8" stroke-width="2" stroke-dasharray="4 7"/>
              <circle cx="170" cy="176" r="6" fill="<?= $N ?>"/><?= $t(170, 206, 'DAC', 12, 'jr-t', ' text-anchor="middle" letter-spacing="1"') ?><?= $t(170, 218, 'Dhaka', 8, 'jr-s', ' text-anchor="middle"') ?>
              <circle cx="430" cy="176" r="12" fill="#FDE8EA"<?= $fx('s:0>1.5 o:0>1@.8,1') ?>/><circle cx="430" cy="176" r="6" fill="<?= $R ?>"/><?= $t(430, 206, 'KUL', 12, 'jr-t jr-r', ' text-anchor="middle" letter-spacing="1"') ?><?= $t(430, 218, 'Kuala Lumpur', 8, 'jr-s', ' text-anchor="middle"') ?>
              <g transform="translate(170 176)"><g<?= $fx('x:0>260@0,.9') ?>><g<?= $fx('y:0>-78@0,.45') ?>><g<?= $fx('y:0>78@.45,.9') ?>><g<?= $fx('r:-48>48@0,.9') ?>>
                <circle r="17" fill="#fff" filter="url(#jr-sh)"/>
                <g fill="<?= $N ?>"><path d="M-12 -2.2 H9 C12.5 -2.2 14 -1 14 0 C14 1 12.5 2.2 9 2.2 H-12 Z"/><path d="M-2 -2 L-8 -13 H-4.5 L5 -2 Z M-2 2 L-8 13 H-4.5 L5 2 Z"/><path d="M-10 -2 L-13.5 -7.5 H-11 L-6.5 -2 Z M-10 2 L-13.5 7.5 H-11 L-6.5 2 Z"/></g>
              </g></g></g></g></g>
              <g transform="translate(300 258)"><g<?= $fx('o:0>1 y:12>0@.1,.4') ?>>
                <rect x="-92" y="-24" width="184" height="48" rx="10" class="jr-card"/>
                <rect x="38" y="-24" width="54" height="48" rx="10" fill="#F4F7FB"/><path d="M38 -20 V20" stroke="#DCE6F2" stroke-dasharray="2 3"/>
                <?= $t(-80, -8, 'BOARDING PASS', 7, 'jr-s', ' letter-spacing="1.2"') ?>
                <?= $t(-80, 10, 'DAC', 13) ?><path d="M-44 6 h24 M-25 2 l5 4 l-5 4" class="jr-l" stroke-width="1.6"/><?= $t(-14, 10, 'KUL', 13, 'jr-t jr-r') ?>
                <?php for ($b = 0; $b < 9; $b++): ?><rect x="<?= 47 + $b * 4 ?>" y="-12" width="<?= $b % 3 ? 1.6 : 2.6 ?>" height="24" fill="<?= $N ?>"/><?php endfor; ?>
              </g></g>
            </g>

            <!-- 9 Airport pickup: route on a map -->
            <g data-scene="8" transform="translate(<?= 8 * $W ?> 0)">
              <rect x="160" y="44" width="280" height="236" rx="16" class="jr-card"/>
              <rect x="168" y="52" width="264" height="220" rx="10" fill="#F3F7F4"/>
              <path d="M330 52 h102 v80 c-30 10 -60 0 -102 -20 Z" fill="#DDEFE0"/><path d="M168 220 c40 -10 60 10 90 52 h-90 Z" fill="#DCEBF8"/>
              <g stroke="#fff" stroke-width="10" fill="none" stroke-linecap="round"><path d="M168 120 H432 M168 206 H432 M234 52 V272 M366 52 V272"/></g>
              <path d="M200 238 H234 V120 H366 V96" fill="none" stroke="<?= $R ?>" stroke-width="2.6" stroke-dasharray="1 6" stroke-linecap="round"/>
              <g transform="translate(200 238)"><circle r="7" fill="<?= $N ?>"/><path d="M-3 0 h6 M0 -3 v6" stroke="#fff" stroke-width="1.6"/></g>
              <g transform="translate(182 258)"><rect x="-8" y="-9" width="44" height="17" rx="8.5" fill="#fff" filter="url(#jr-sh)"/><?= $t(14, 3, 'Airport', 8, 'jr-t', ' text-anchor="middle"') ?></g>
              <g transform="translate(366 90)"><g<?= $fx('y:-30>0 o:0>1@.6,.85') ?>><path d="M0 14 C-8 4 -12 -1 -12 -8 a12 12 0 0 1 24 0 C12 -1 8 4 0 14 Z" fill="<?= $R ?>"/><circle cy="-8" r="4.5" fill="#fff"/>
                <g transform="translate(18 -14)"><rect x="0" y="-9" width="50" height="18" rx="9" fill="#fff" filter="url(#jr-sh)"/><?= $t(25, 3.2, 'Campus', 8, 'jr-t', ' text-anchor="middle"') ?></g></g></g>
              <g transform="translate(200 238)"><g<?= $fx('x:0>34@0,.12') ?>><g<?= $fx('y:0>-118@.12,.45') ?>><g<?= $fx('x:0>132@.45,.75') ?>><g<?= $fx('r:0>-90@.1,.14') ?>>
                <rect x="-13" y="-8" width="26" height="16" rx="5" fill="<?= $N ?>" filter="url(#jr-sh)"/><rect x="2" y="-5.5" width="7" height="11" rx="2" fill="#8DB8E8"/><rect x="-9" y="-5.5" width="6" height="11" rx="2" fill="#8DB8E8"/>
              </g></g></g></g></g>
            </g>

            <!-- 10 Accommodation: building + key card -->
            <g data-scene="9" transform="translate(<?= 9 * $W ?> 0)">
              <rect x="176" y="60" width="132" height="214" rx="10" fill="#fff" stroke="#DCE6F2" stroke-width="1.5" filter="url(#jr-sh)"/>
              <rect x="176" y="60" width="132" height="16" rx="8" fill="<?= $N ?>"/><rect x="176" y="68" width="132" height="8" fill="<?= $N ?>"/>
              <?php $wi = 0; for ($r = 0; $r < 5; $r++): for ($c = 0; $c < 3; $c++): $wx = 192 + $c * 36; $wy = 88 + $r * 30; ?>
                <rect x="<?= $wx ?>" y="<?= $wy ?>" width="28" height="18" rx="3" fill="#EEF3F9"/>
                <?php if (in_array($wi, [1, 3, 5, 7, 9, 10, 13], true)): ?><rect x="<?= $wx ?>" y="<?= $wy ?>" width="28" height="18" rx="3" fill="#FFE3A3"<?= $fx('o:0>1@' . round(.1 + $wi * .035, 2) . ',' . round(.2 + $wi * .035, 2)) ?>/><?php endif; ?>
              <?php $wi++; endfor; endfor; ?>
              <rect x="230" y="244" width="24" height="30" rx="3" fill="<?= $N ?>"/>
              <circle cx="164" cy="258" r="14" fill="#BFE0C2"/><circle cx="320" cy="254" r="18" fill="#BFE0C2"/>
              <g transform="translate(392 168)"><g<?= $fx('o:0>1 x:16>0@.45,.8') ?>>
                <rect x="-62" y="-70" width="124" height="140" rx="14" class="jr-card"/>
                <circle cx="-34" cy="-40" r="16" fill="#FFF3D6"/><circle cx="-39" cy="-40" r="5.5" fill="none" stroke="#D99A1E" stroke-width="2.4"/><path d="M-33.5 -40 H-22 M-25 -40 V-35 M-22 -40 V-36" stroke="#D99A1E" stroke-width="2.4" stroke-linecap="round"/>
                <?= $t(-48, -4, 'Your room', 12) ?><?= $t(-48, 10, 'Ready to move in', 8, 'jr-s') ?>
                <?= $chip(-48, 22, 'Near campus') ?><?= $chip(-48, 42, 'Move-in help', ' jr-chip--g') ?>
              </g></g>
            </g>

            <!-- 11 We stay with you -->
            <g data-scene="10" transform="translate(<?= 10 * $W ?> 0)">
              <circle cx="300" cy="160" r="70" fill="#F1F6FC"/><circle cx="300" cy="160" r="70" fill="none" stroke="#DCE6F2" stroke-dasharray="3 6"/>
              <g transform="translate(300 152)"><g<?= $fx('y:14>0 o:0>1@0,.35') ?>><path d="M0 -24 L48 -6 L0 12 L-48 -6 Z" fill="<?= $N ?>"/><path d="M-28 3 v16 c17 11 39 11 56 0 v-16" fill="<?= $N ?>"/><path d="M48 -6 v22" stroke="<?= $R ?>" stroke-width="2.6" stroke-linecap="round"/><circle cx="48" cy="19" r="4" fill="<?= $R ?>"/></g></g>
              <?= $t(300, 204, 'Abroadigo', 9, 'jr-t', ' text-anchor="middle"') ?>
              <?php foreach ([[186, 84, 'chat', 'Support'], [414, 84, 'doc', 'Documents'], [186, 220, 'home', 'Housing'], [414, 220, 'star', 'New goals']] as $k => [$cx, $cy, $ic, $lab]): $a = round(.3 + $k * .14, 2); ?>
                <g transform="translate(<?= $cx ?> <?= $cy ?>)"><g<?= $fx('s:.5>1 o:0>1@' . $a . ',' . ($a + .2)) ?>>
                  <circle r="22" class="jr-card"/>
                  <?php if ($ic === 'chat'): ?><path d="M-7.5 7.5 l1.8 -4.8 a8.5 8.5 0 1 1 3 3 Z" class="jr-l"/>
                  <?php elseif ($ic === 'doc'): ?><path d="M-6 -9 h8 l5 5 v13 h-13 Z M2 -9 v5 h5" class="jr-l"/>
                  <?php elseif ($ic === 'home'): ?><path d="M-9 0 l9 -8 l9 8 v9 h-18 Z" class="jr-l"/>
                  <?php else: ?><path d="M0 -9 l2.7 5.6 6.1 .9 -4.4 4.3 1 6.1 -5.4 -2.9 -5.4 2.9 1 -6.1 -4.4 -4.3 6.1 -.9 Z" fill="<?= $R ?>"/><?php endif; ?>
                  <?= $t(0, 38, $lab, 9, 'jr-t', ' text-anchor="middle"') ?>
                </g></g>
              <?php endforeach; ?>
            </g>
          </g>
        </svg>

        <div class="jr__over container">
          <div class="jr__head">
            <?php if (($d['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><?= eyebrow_html($d['eyebrow']) ?></p><?php endif; ?>
            <?php if (($d['title'] ?? '') !== ''): ?><h2 class="jr__title"><?= e($d['title']) ?></h2><?php endif; ?>
          </div>
          <div class="jr__text" aria-live="polite">
            <p class="jr__num"><b data-jr-num>01</b><span>/ <?= sprintf('%02d', $n) ?></span></p>
            <div class="jr__steps">
              <?php foreach ($steps as $i => $s): [$h, $p] = $copy[$i] ?? [$s['title'], $s['short_text']]; ?>
                <div class="jr__step<?= $i === 0 ? ' is-on' : '' ?>" data-jr-name="<?= $i ?>">
                  <p class="jr__kicker"><?= e($s['title']) ?></p>
                  <h3 class="jr__h"><?= e($h) ?></h3>
                  <p class="jr__p"><?= e($p) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if ($btn !== ''): ?><div class="jr__btn"><?= $btn ?></div><?php endif; ?>
          </div>
          <div class="jr__bar" aria-hidden="true"><span></span></div>
          <?php if ($btn !== ''): ?><div class="jr__btn jr__btn--m"><?= $btn ?></div><?php endif; ?>
          <div class="jr__dots"><?php foreach ($steps as $i => $s): ?><button type="button" class="jr__dot<?= $i === 0 ? ' is-on' : '' ?>" data-jr-go="<?= $i ?>" aria-label="Step <?= $i + 1 ?>: <?= e($s['title']) ?>"></button><?php endforeach; ?></div>
        </div>
      </div>
    </div>
  </div>
</section>
