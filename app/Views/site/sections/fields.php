<?php
/** S6 Find your direction (brochure 03): three per row, each field an animated illustration + name,
 *  subtitle and three example subjects. No boxes; the whole item links to the field page. */
use App\Core\DB;
use App\Services\Sections;

$fields = DB::all('SELECT id, slug, name, subtitle, art, example_subjects FROM study_fields WHERE is_visible = 1 ORDER BY sort_order');
if (!$fields) { return; }
$btn = Sections::button($d['button'] ?? null);
?>
<?= $this->partial('site/sections/_open', ['extra' => 'fx-sec']) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d, 'center' => true]) ?>
    <ul class="fx-grid" role="list">
      <?php foreach ($fields as $i => $f):
        $subs = array_slice(array_values(array_filter(array_map(static fn ($s) => trim(strip_tags(pt((string) $s))), json_decode((string) $f['example_subjects'], true) ?: []))), 0, 2); ?>
        <li class="fx" data-reveal style="--d:<?= $i % 3 ?>">
          <div class="fx__art"><?= $this->partial('site/partials/field-art', ['art' => $f['art']]) ?></div>
          <div class="fx__text">
            <h3 class="fx__name"><a class="card__link" href="/fields-of-study/<?= e($f['slug']) ?>"><?php $w = preg_split('/\s+/u', trim($f['name'])); $last = array_pop($w); ?><span><?= e(implode(' ', $w)) ?><?= $w ? ' ' : '' ?><span class="fx__last"><?= e($last) ?><?= icon('arrow-right', 'icon fx__arrow') ?></span></span></a></h3>
            <?php if (trim((string) $f['subtitle']) !== ''): ?><p class="fx__sub"><?= pt($f['subtitle']) ?></p><?php endif; ?>
            <?php if ($subs): ?><ul class="fx__chips" role="list"><?php foreach ($subs as $s): ?><li><?= $s ?></li><?php endforeach; ?></ul><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($d['cta_text'] !== '' || $btn !== ''): ?>
      <div class="sec-foot sec-foot--center">
        <?php if ($d['cta_text'] !== ''): ?><p class="sec-foot__line"><?= e($d['cta_text']) ?></p><?php endif; ?>
        <?= $btn ?>
      </div>
    <?php endif; ?>
  </div>
</section>
