<?php
/**
 * Process Steps (PLAN 10.6): all steps as one sortable repeater (page-editor.js, "process" mode)
 * with a live mini preview of the timeline at the top. Vars: $state, $lastEdit, $revisionCount, $links
 */
use App\Services\ProcessService;

$this->layout('admin/layout', [
    'title'       => 'Process Steps',
    'description' => 'The step-by-step journey shown as the scroll-animated timeline on Our Process and as the dotted line on the home page.',
    'active'      => 'process',
    'crumbs'      => [['Process Steps', null]],
]);
$p = $state['page'];
$cfg = ['id' => 0, 'entity' => 'process', 'noSeo' => true, 'endpoint' => admin_url('process'), 'updated' => '', 'draftKey' => 'abg-process-draft', 'titleKey' => 'steps'];
?>
<?php $this->start('head'); ?>
<link rel="stylesheet" href="/assets/admin/vendor/cropper.min.css">
<?php $this->stop(); ?>

<?php $this->start('actions'); ?>
  <a class="btn btn--ghost" href="/process" target="_blank" rel="noopener"><?= icon('external-link') ?><span class="hide-sm">View page</span></a>
  <button class="btn btn--primary" type="button" data-pe-save><?= icon('save') ?>Save</button>
<?php $this->stop(); ?>

<?php $this->start('help'); ?>
  <p>Each step becomes one card on the <b>Our Process</b> timeline. The step number comes from the order — drag a step by its handle to move it.</p>
  <h3>How many steps</h3>
  <p>Between <?= ProcessService::MIN ?> and <?= ProcessService::MAX ?>. The animation adapts to any number. Switch a step off to hide it without deleting it.</p>
  <h3>Short vs. more detail</h3>
  <p>The short text is shown on every card. “More detail” is optional and shown only on the process page, under a “More detail” toggle.</p>
  <h3>Be careful with promises</h3>
  <p>The page always shows: “Official admission and Student Pass decisions are made by universities and Malaysian authorities.” Don’t promise approvals or timings you can’t keep.</p>
<?php $this->stop(); ?>

<script type="application/json" id="pe-config"><?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>

<section class="card ps-preview" aria-labelledby="ps-prev-title">
  <div class="ps-preview__head">
    <h2 id="ps-prev-title"><?= icon('eye') ?>Live preview</h2>
    <p><span data-ps-count><?= count(array_filter($p['steps'], static fn ($s) => $s['visible'])) ?></span> steps shown · updates as you type</p>
  </div>
  <div class="ps-track" data-ps-track aria-hidden="true"></div>
</section>

<div class="pe pe--entity pe--process" id="pe">
  <div class="pe__main">
    <div class="pe-draft" id="pe-draft" role="status" hidden>
      <span class="pe-draft__icon"><?= icon('rotate-ccw') ?></span>
      <p><b>Unsaved changes found on this device</b> <span data-pe-draft-when></span>. Restore them?</p>
      <div class="pe-draft__btns"><button class="btn btn--primary btn--sm" type="button" data-pe-draft-restore>Restore</button><button class="btn btn--ghost btn--sm" type="button" data-pe-draft-discard>Discard</button></div>
    </div>
    <div data-scope data-pe-scope="page">
      <?= $this->partial('admin/partials/process-panel', ['p' => $p]) ?>
    </div>
  </div>

  <aside class="pe__side" aria-label="Save">
    <div class="card pe-card pe-pub">
      <button class="btn btn--primary btn--block" type="button" data-pe-save><?= icon('save') ?>Save changes</button>
      <p class="pe-hint" data-pe-hint><?= icon('circle-check') ?>All changes saved</p>
      <dl class="pe-meta">
        <div><dt>Shown on</dt><dd><a href="/process" target="_blank" rel="noopener" data-pe-url>/process</a> and the home page</dd></div>
        <div><dt>Last edited</dt><dd data-pe-edited><?= $lastEdit ? e(($lastEdit['name'] ?? 'Someone') . ', ' . time_ago($lastEdit['created_at'])) : 'Not yet' ?></dd></div>
        <div><dt>Revisions</dt><dd><button class="link" type="button" data-pe-revisions data-pe-revcount><?= (int) $revisionCount ?> saved version<?= $revisionCount === 1 ? '' : 's' ?></button></dd></div>
      </dl>
    </div>
    <div class="card pe-card ps-tips">
      <h2><?= icon('lightbulb') ?>Good steps</h2>
      <ul>
        <li>Start each title with the outcome (“Offer Letter Received”).</li>
        <li>Say what <b>we</b> do and what the <b>student</b> does.</li>
        <li>Use an estimated time only when it is usually true.</li>
      </ul>
    </div>
  </aside>
</div>

<div class="pe-bar">
  <p class="pe-hint" data-pe-hint><?= icon('circle-check') ?>All changes saved</p>
  <button class="btn btn--primary btn--sm" type="button" data-pe-save><?= icon('save') ?>Save</button>
</div>

<?= $this->partial('admin/partials/editor-dialogs', ['links' => $links]) ?>

<?php $this->start('scripts'); ?>
<script src="/assets/admin/vendor/cropper.min.js"></script>
<script src="/assets/admin/vendor/sortable.min.js"></script>
<script src="<?= e(asset('admin/js/media.js')) ?>"></script>
<script src="<?= e(asset('admin/js/page-editor.js')) ?>"></script>
<script src="<?= e(asset('admin/js/process-admin.js')) ?>"></script>
<?php $this->stop(); ?>
