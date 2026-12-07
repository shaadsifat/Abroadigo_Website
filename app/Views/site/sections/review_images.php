<?php
/** Student reviews as images (real Abroadigo reviews only): scroll-snap slider, auto-advance + drag/swipe.
 *  1 card on phones (with a peek of the next), 3 on desktop. Hidden until at least one review has an image. */
use App\Services\Sections;

$reviews = array_values(array_filter($d['reviews'] ?? [], static fn ($r) => !empty($r['image'])));
if (!$reviews) { return; }
$btn = Sections::button($d['button'] ?? null);
$speed = (int) ($d['speed'] ?? 5);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'rv-sec']) ?>
  <div class="container">
    <div class="rv__top">
      <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
      <div class="rv__nav" aria-hidden="<?= count($reviews) > 1 ? 'false' : 'true' ?>">
        <button type="button" class="rv__arrow" data-rv-prev aria-label="Previous review"><?= icon('arrow-left') ?></button>
        <button type="button" class="rv__arrow" data-rv-next aria-label="Next review"><?= icon('arrow-right') ?></button>
      </div>
    </div>
  </div>
  <div class="rv" data-js="<?= e(asset('js/reviews.js')) ?>" data-speed="<?= $speed ?>">
    <ul class="rv__track" role="list" tabindex="0" aria-label="Student reviews, scroll sideways">
      <?php foreach ($reviews as $i => $r): $name = trim((string) ($r['name'] ?? '')); $txt = trim((string) ($r['text'] ?? ''));
        $alt = $txt !== '' ? ($name !== '' ? "Review by $name: " : 'Student review: ') . $txt : ($name !== '' ? "Review by $name" : 'Student review');
        $href = (Sections::href($r["link"] ?? null) ?? [""])[0]; ?>
        <li class="rv__item" data-i="<?= $i ?>" data-name="<?= e($name) ?>"<?= $href !== '' ? ' data-href="' . e($href) . '"' : '' ?>>
          <figure class="rv__card">
            <button type="button" class="rv__open" aria-label="<?= e('Open review' . ($name !== '' ? " by $name" : '') . ' to read') ?>">
              <?= media_picture((int) $r['image'], 'review_card', ['alt' => $alt, 'class' => 'rv__img', 'loading' => 'lazy']) ?>
              <span class="rv__zoom" aria-hidden="true"><?= icon('eye') ?></span>
            </button>
            <?php if ($href !== ''): ?><figcaption><a class="rv__src" href="<?= e($href) ?>" target="_blank" rel="noopener nofollow">See the original review<?= icon('arrow-up-right', 'icon icon--xs') ?></a></figcaption><?php endif; ?>
          </figure>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (count($reviews) > 1): ?>
      <div class="rv__dots" aria-hidden="true"><?php foreach ($reviews as $i => $r): ?><span class="rv__dot<?= $i === 0 ? ' is-on' : '' ?>"></span><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
  <dialog class="rvx" aria-label="Student review">
    <div class="rvx__bar"><span class="rvx__count" data-rvx-count></span><span class="rvx__name" data-rvx-name></span>
      <button type="button" class="rvx__btn rvx__close" data-rvx-close aria-label="Close"><?= icon('x') ?></button></div>
    <div class="rvx__stage" data-rvx-stage></div>
    <a class="rvx__src" data-rvx-src href="#" target="_blank" rel="noopener nofollow" hidden>See the original review<?= icon('arrow-up-right', 'icon icon--xs') ?></a>
    <button type="button" class="rvx__btn rvx__nav rvx__nav--prev" data-rvx-prev aria-label="Previous review"><?= icon('arrow-left') ?></button>
    <button type="button" class="rvx__btn rvx__nav rvx__nav--next" data-rvx-next aria-label="Next review"><?= icon('arrow-right') ?></button>
  </dialog>
  <?php if ($btn !== ''): ?><div class="container sec-foot sec-foot--center"><?= $btn ?></div><?php endif; ?>
</section>
