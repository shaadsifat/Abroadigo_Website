<?php
/** S8 Featured universities: featured ones in featured order; until some are featured, the first N. */
use App\Services\Catalog;
use App\Services\Sections;

$count = in_array((int) $d['count'], [3, 6, 9], true) ? (int) $d['count'] : 6;
$all = Catalog::universities();
$feat = array_values(array_filter($all, static fn ($u) => $u['is_featured']));
usort($feat, static fn ($a, $b) => [$a['featured_order'], $a['name']] <=> [$b['featured_order'], $b['name']]);
$unis = array_slice($feat ?: $all, 0, $count);
if (!$unis) { return; }
$btn = Sections::button($d['button'] ?? null);
$levels = Catalog::levelNames();
?>
<?= $this->partial('site/sections/_open', []) ?>
  <div class="container">
    <?= $this->partial('site/sections/_head', ['d' => $d]) ?>
    <div class="grid grid--3 snap-row">
      <?php foreach ($unis as $i => $u): ?><?= $this->partial('site/partials/uni-card', ['u' => $u, 'i' => $i, 'levelNames' => $levels]) ?><?php endforeach; ?>
    </div>
    <?php if ($btn !== ''): ?><div class="sec-foot sec-foot--center"><?= $btn ?></div><?php endif; ?>
  </div>
</section>
