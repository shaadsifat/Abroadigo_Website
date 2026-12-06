<?php
/** S7 Process preview: compact line of numbered dots that fills red when it scrolls into view (PLAN 7.5). */
use App\Core\DB;
use App\Services\Sections;

$steps = DB::all('SELECT title, icon FROM process_steps WHERE is_visible = 1 ORDER BY sort_order, id');
if (!$steps) { return; }
$n = count($steps);
$btn = Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'pp-sec']) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
  </div>
  <div class="pp" data-pp style="--n:<?= $n ?>">
    <div class="pp__track">
    <span class="pp__line" aria-hidden="true"><span class="pp__fill"></span></span>
    <ol class="pp__list" aria-label="Our <?= $n ?>-step process">
      <?php foreach ($steps as $i => $s): ?>
        <li class="pp__step" style="--i:<?= $i ?>">
          <span class="pp__dot"><?= $i === $n - 1 ? icon('heart-handshake', 'icon icon--sm') : sprintf('%02d', $i + 1) ?></span>
          <span class="pp__label"><?= e($s['title']) ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
    </div>
  </div>
  <div class="container">
    <div class="sec-foot">
      <p class="footnote"><?= icon('info', 'icon icon--sm') ?>Official admission and Student Pass decisions are made by universities and Malaysian authorities. We guide you through the process; approvals are not guaranteed.</p>
      <?= $btn ?>
    </div>
  </div>
</section>
