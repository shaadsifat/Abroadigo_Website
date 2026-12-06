<?php
/** Services index grid (PLAN 6.10): every visible service as a card, optionally grouped by stage. */
use App\Core\DB;

$all = DB::all('SELECT id, slug, title, summary, icon, group_key FROM services WHERE is_visible = 1 ORDER BY sort_order, id');
if (!$all) { return; }
$labels = [
    'before' => ['Before you apply', 'Choosing the right university and getting your offer.', 'compass'],
    'journey' => ['Visa & travel', 'From the Student Pass to landing in Malaysia.', 'plane-takeoff'],
    'after' => ['After you arrive', 'Settling in and starting your studies.', 'house'],
    'extra' => ['Extra support', 'We stay with you for the whole of your studies.', 'heart-handshake'],
];
$groups = [];
if (!empty($d['grouped'])) {
    foreach ($all as $s) {
        $groups[$s['group_key']][] = $s;
    }
    $groups = array_filter(array_replace(array_fill_keys(array_keys($labels), []), $groups));
} else {
    $groups = ['' => $all];
}
$i = 0;
?>
<?= $this->partial('site/sections/_open', ['extra' => 'svc-sec']) ?>
  <div class="container">
    <?php foreach ($groups as $key => $list): ?>
      <div class="svc-group">
        <?php if ($key !== '' && isset($labels[$key])): [$t, $sub, $ic] = $labels[$key]; ?>
          <div class="svc-group__head">
            <span class="svc-group__n" aria-hidden="true"><?= icon($ic) ?></span>
            <div><h2><?= e($t) ?></h2><p><?= e($sub) ?></p></div>
          </div>
        <?php endif; ?>
        <div class="grid grid--3">
          <?php foreach ($list as $s): ?><?= $this->partial('site/partials/svc-card', ['s' => $s, 'i' => $i++, 'heading' => $key === '' ? 'h2' : 'h3']) ?><?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
