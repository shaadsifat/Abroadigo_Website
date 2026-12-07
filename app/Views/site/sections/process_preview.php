<?php
/** S7 Your study journey: a WhatsApp-style chat story of the process steps.
 *  Desktop: the section pins under the sticky header and the story moves only with scroll (scrubbed).
 *  Phones/tablets: a swipeable slider that moves on by itself when left alone.
 *  Step titles/texts come from Process Steps; the chat messages below are a fixed illustration. */
use App\Core\DB;
use App\Services\Sections;

$steps = DB::all('SELECT title, short_text, icon FROM process_steps WHERE is_visible = 1 ORDER BY sort_order, id');
if (!$steps) { return; }
$n = count($steps);
$btn = Sections::button($d['button'] ?? null);
$unis = array_column(DB::all("SELECT name AS n FROM universities WHERE status = 'published' ORDER BY sort_order, name LIMIT 3"), 'n');

// One chat moment per step: [who (s = student, a = Abroadigo), kind, text, extra].
$chat = [
    [['s', 'text', 'Hi Abroadigo! I finished my HSC and I want to study in Malaysia.'], ['a', 'text', 'Welcome! Tell us your results and goals. Let us book your free session.']],
    [['a', 'unis', 'Here is your shortlist, based on your results, interests and budget.', $unis], ['s', 'text', 'I choose the first one!']],
    [['a', 'file', 'Offer letter.pdf', 'Congratulations, your offer letter is here!']],
    [['a', 'list', 'Let us prepare your visa documents together.', ['Passport', 'Photos', 'Forms']]],
    [['a', 'text', 'Your High Commission visit is set. Here is what to bring.'], ['s', 'text', 'Thank you, I am ready.']],
    [['a', 'badge', 'Visa approved', 'Your approval has arrived. Let us plan the next steps.']],
    [['a', 'text', 'Here are the university payment instructions, step by step.'], ['s', 'check', 'Payment done']],
    [['s', 'ticket', 'Dhaka', 'Kuala Lumpur']],
    [['a', 'pin', 'Welcome to Malaysia! Our team is waiting for you at arrivals.']],
    [['a', 'text', 'Your room is ready. Here are your keys.'], ['s', 'text', 'Love it, thank you!']],
    [['a', 'text', 'We are with you all the way. Message us any time.'], ['s', 'text', 'Starting my classes tomorrow!']],
];
for ($i = count($chat); $i < $n; $i++) { $chat[] = [['a', 'text', $steps[$i]['title']]]; }

$bubble = static function (array $b) {
    [$who, $kind, $text] = $b; $x = $b[3] ?? null;
    $h = '<div class="jr-b jr-b--' . $who . ' jr-b--' . $kind . '">';
    $h .= match ($kind) {
        'unis' => '<p>' . e($text) . '</p><div class="jr-b__unis">' . implode('', array_map(static fn ($u) => '<span>' . icon('graduation-cap', 'icon icon--xs') . e($u) . '</span>', $x ?: [])) . '</div>',
        'file' => '<div class="jr-b__file"><span class="jr-b__ficon">' . icon('file-check') . '</span><span><b>' . e($text) . '</b><small>PDF</small></span></div><p>' . e($x) . '</p>',
        'list' => '<p>' . e($text) . '</p><ul class="jr-b__list">' . implode('', array_map(static fn ($l) => '<li>' . icon('check', 'icon icon--xs') . e($l) . '</li>', $x)) . '</ul>',
        'badge' => '<div class="jr-b__badge">' . icon('badge-check') . '<b>' . e($text) . '</b></div><p>' . e($x) . '</p>',
        'check' => '<p class="jr-b__done">' . icon('circle-check', 'icon icon--sm') . e($text) . '</p>',
        'ticket' => '<div class="jr-b__ticket"><span>' . e($text) . '</span>' . icon('plane') . '<span>' . e($x) . '</span></div><p>Boarding now. See you in Malaysia!</p>',
        'pin' => '<div class="jr-b__pin">' . icon('map-pin') . '<span>Arrivals hall</span></div><p>' . e($text) . '</p>',
        default => '<p>' . e($text) . '</p>',
    };
    return $h . '<span class="jr-b__meta">' . ($who === 's' ? icon('check', 'icon') . icon('check', 'icon') : '') . '</span></div>';
};
$phoneHead = '<div class="jr-phone__head"><span class="jr-phone__av"><img src="/assets/brand/abroadigo-mark.png" alt="" width="34" height="34" loading="lazy"></span><span><b>Abroadigo Education</b><small>online</small></span>' . brand_icon('whatsapp') . '</div>';
?>
<?= $this->partial('site/sections/_open', ['extra' => 'jr-sec']) ?>
  <div class="jr" data-js="<?= e(asset('js/journey.js')) ?>" style="--n:<?= $n ?>">
    <div class="jr__pin">
      <div class="container jr__grid">
        <div class="jr__copy">
          <?php if (($d['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><?= eyebrow_html($d['eyebrow']) ?></p><?php endif; ?>
          <?php if (($d['title'] ?? '') !== ''): ?><h2 class="jr__title"><?= e($d['title']) ?></h2><?php endif; ?>
          <div class="jr__steps" aria-live="polite">
            <?php foreach ($steps as $i => $s): ?>
              <article class="jr__step<?= $i === 0 ? ' is-on' : '' ?>" data-jr-step="<?= $i ?>">
                <p class="jr__count"><span class="jr__icon"><?= icon($s['icon'] ?: 'check') ?></span><b><?= sprintf('%02d', $i + 1) ?></b> / <?= sprintf('%02d', $n) ?></p>
                <h3><?= e($s['title']) ?></h3>
                <p class="jr__text"><?= pt($s['short_text']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
          <ol class="jr__rail" aria-label="Steps">
            <?php foreach ($steps as $i => $s): ?><li><button type="button" class="jr__dot<?= $i === 0 ? ' is-on' : '' ?>" data-jr-go="<?= $i ?>" aria-label="Step <?= $i + 1 ?>: <?= e($s['title']) ?>"></button></li><?php endforeach; ?>
            <span class="jr__fill" aria-hidden="true"></span>
          </ol>
          <div class="jr__foot">
            <?= $btn ?>
            <span class="jr__hint"><?= icon('mouse', 'icon icon--sm') ?>Scroll to follow the journey</span>
          </div>
        </div>
        <div class="jr-phone" aria-hidden="true">
          <?= $phoneHead ?>
          <div class="jr-phone__body"><div class="jr-phone__feed">
            <span class="jr-phone__day">Today</span>
            <?php foreach ($chat as $si => $moment): foreach ($moment as $k => $b): ?>
              <div class="jr-m" data-s="<?= $si ?>" data-k="<?= $k ?>"><?= $bubble($b) ?></div>
            <?php endforeach; endforeach; ?>
          </div></div>
          <div class="jr-phone__input"><span>Message</span><span class="jr-phone__send"><?= icon('send', 'icon icon--sm') ?></span></div>
        </div>
      </div>
    </div>

    <div class="container jr-sl">
      <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
      <div class="jr-sl__track" data-jr-track>
        <?php foreach ($steps as $i => $s): ?>
          <article class="jr-sl__slide" data-jr-slide="<?= $i ?>">
            <p class="jr__count"><span class="jr__icon"><?= icon($s['icon'] ?: 'check') ?></span><b><?= sprintf('%02d', $i + 1) ?></b> / <?= sprintf('%02d', $n) ?></p>
            <h3><?= e($s['title']) ?></h3>
            <p class="jr__text"><?= pt($s['short_text']) ?></p>
            <div class="jr-sl__chat" aria-hidden="true"><?php foreach ($chat[$i] as $b): ?><?= $bubble($b) ?><?php endforeach; ?></div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="jr-sl__dots"><?php foreach ($steps as $i => $s): ?><button type="button" class="jr-sl__dot<?= $i === 0 ? ' is-on' : '' ?>" data-jr-sgo="<?= $i ?>" aria-label="Step <?= $i + 1 ?>"></button><?php endforeach; ?></div>
      <?php if ($btn !== ''): ?><div class="sec-foot sec-foot--center"><?= $btn ?></div><?php endif; ?>
    </div>
  </div>
</section>
