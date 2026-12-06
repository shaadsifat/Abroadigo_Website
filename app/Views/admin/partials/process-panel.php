<?php
/** The steps repeater of the Process Steps editor. Vars: $p (['steps' => [...]]) */
use App\Services\ProcessService;

$f = ProcessService::fields()[0];
?>
<section class="pe-panel" id="pe-p-steps">
  <div class="card pe-card">
    <div class="form-grid ent-grid">
      <?= $this->partial('admin/partials/sf', ['f' => $f, 'v' => $p['steps'] ?? []]) ?>
    </div>
  </div>
</section>
