<?php
/**
 * Full scroll-animated process timeline (PLAN 7.2–7.4). Fully server-rendered <ol> (readable with
 * JS off); process.js adds the states, counter, ring, line fill and riding airplane.
 */
use App\Services\ProcessService;

$steps = ProcessService::steps();
if (!$steps) { return; }
$n = count($steps);
$first = $steps[0];
$wa = wa_msg();
$C = 163.36; // ring circumference (r = 26)
?>
<?= $this->partial('site/sections/_open', ['extra' => 'proc-sec']) ?>
  <div class="container proc" data-proc data-js="<?= e(asset('js/process.js')) ?>" style="--n:<?= $n ?>">
    <div class="proc__mini" aria-hidden="true">
      <p class="proc__mini-text">Step <b data-proc-cur>1</b> of <?= $n ?> · <span data-proc-mini><?= e($first['title']) ?></span></p>
      <span class="proc__mini-bar"><span class="proc__mini-fill"></span></span>
    </div>

    <div class="proc__side">
      <div class="proc__counter">
        <svg class="proc__ring" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="26" class="proc__ring-bg"/><circle cx="30" cy="30" r="26" class="proc__ring-fg" data-proc-ring style="stroke-dasharray:<?= $C ?>;stroke-dashoffset:<?= round($C * (1 - 1 / $n), 2) ?>"/></svg>
        <p class="proc__count"><span class="proc__num"><span data-proc-num>01</span></span><span class="proc__of">/ <?= sprintf('%02d', $n) ?></span></p>
      </div>
      <p class="proc__label">Step</p>
      <p class="proc__title" data-proc-title aria-live="polite"><?= e($first['title']) ?></p>
      <p class="proc__hint">Scroll to follow the journey - from your first hello to studying in Malaysia.</p>
      <?= wa_button($d['wa_label'] !== '' ? $d['wa_label'] : 'Chat on WhatsApp', $wa, 'btn--sm', ['wa-ctx' => 'process-side']) ?>
    </div>

    <div class="proc__track">
      <h2 class="sr-only">The <?= $n ?> steps</h2>
      <div class="proc__line" aria-hidden="true"><span class="proc__fill"></span><span class="proc__plane"><?= icon('plane') ?></span></div>
      <ol class="process" aria-label="Our <?= $n ?>-step process">
        <?php foreach ($steps as $i => $s):
            $num = sprintf('%02d', $i + 1);
            $fly = str_starts_with($s['icon'], 'plane') || stripos($s['title'], 'fly') !== false;
            $img = $s['image'] ? media_picture((int) $s['image'], 'gallery_4x3', ['alt' => '', 'sizes' => '(max-width: 1023px) 100vw, 520px']) : ''; ?>
          <li class="proc-step" id="step-<?= $i + 1 ?>" data-proc-step="<?= $i ?>" data-title="<?= e($s['title']) ?>"<?= $fly ? ' data-fly' : '' ?>>
            <span class="proc-step__dot" aria-hidden="true"><?= icon('check', 'icon proc-step__check') ?></span>
            <article class="proc-step__card">
              <div class="proc-step__top">
                <span class="proc-step__pill">Step <?= $num ?></span>
                <?php if ($s['duration_hint'] !== ''): ?><span class="proc-step__time"><?= icon('clock', 'icon icon--xs') ?><?= e($s['duration_hint']) ?></span><?php endif; ?>
              </div>
              <div class="proc-step__head">
                <span class="icon-circle proc-step__icon"><?= icon($s['icon'] ?: 'circle-check') ?></span>
                <h3 class="proc-step__title"><?= e($s['title']) ?></h3>
              </div>
              <p class="proc-step__text"><?= e(html_entity_decode(pt($s['short_text']), ENT_QUOTES)) ?></p>
              <?php if ($img !== ''): ?><div class="proc-step__media"><?= $img ?></div><?php endif; ?>
              <?php if (trim($s['long_text']) !== ''): ?>
                <details class="proc-step__more"><summary>More detail<?= icon('chevron-down', 'icon icon--sm') ?></summary><p><?= nl2br(e(html_entity_decode(pt($s['long_text']), ENT_QUOTES))) ?></p></details>
              <?php endif; ?>
              <?php if ($s['href']): ?><a class="link-arrow proc-step__cta" href="<?= e($s['href'][0]) ?>"<?= $s['href'][1] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($s['cta']['label']) ?> <?= icon('arrow-right') ?></a><?php endif; ?>
            </article>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="proc__end" aria-hidden="true"><span class="proc__confetti"><?php for ($k = 0; $k < 12; $k++): ?><i style="--k:<?= $k ?>"></i><?php endfor; ?></span></div>
    </div>

    <?php if (trim($d['note']) !== ''): ?><p class="proc__note"><?= icon('info', 'icon icon--sm') ?><?= e($d['note']) ?></p><?php endif; ?>
  </div>
</section>
