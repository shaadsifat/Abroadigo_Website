<?php
/** Dialogs shared by the entity and process editors: icon picker, confirm, revisions, link options, media library. Vars: $links */
use App\Services\EntityService;
?>
<!-- Icon picker -->
<dialog class="mdm mdm--icons" id="pe-icon-dlg" aria-labelledby="pe-icon-title">
  <div class="mdm__head">
    <div><h2 id="pe-icon-title">Choose an icon</h2><p class="mdm__sub"><?= count(\App\Services\Sections::icons()) ?> line icons that match the site style.</p></div>
    <button class="adm-iconbtn" type="button" data-mdm-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <div class="mdm__bar"><label class="toolbar__search"><?= icon('search') ?><span class="sr-only">Search icons</span><input class="input" type="search" id="pe-icon-q" placeholder="Search icons… e.g. plane, book, home" autocomplete="off"></label></div>
  <div class="mdm__body">
    <div class="ig" id="pe-icon-grid" role="listbox" aria-label="Icons">
      <?php foreach (\App\Services\Sections::icons() as $ic): ?>
        <button type="button" class="ig__item" role="option" aria-selected="false" data-icon="<?= e($ic) ?>" title="<?= e($ic) ?>"><?= icon($ic) ?><span><?= e(str_replace('-', ' ', $ic)) ?></span></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="mdm__foot"><button class="btn btn--ghost" type="button" data-icon-clear><?= icon('x') ?>No icon</button></div>
</dialog>

<dialog class="mdm mdm--sm" id="pe-confirm" aria-labelledby="pe-confirm-title">
  <div class="mdm__pad pe-confirm">
    <span class="pe-confirm__icon"><?= icon('triangle-alert') ?></span>
    <div><h2 id="pe-confirm-title" data-confirm-title></h2><p data-confirm-text></p></div>
  </div>
  <div class="mdm__foot">
    <button class="btn btn--secondary" type="button" data-confirm-no>Cancel</button>
    <button class="btn btn--danger" type="button" data-confirm-yes>Delete</button>
  </div>
</dialog>

<div class="adm-drawer-backdrop" id="pe-rev-backdrop" hidden></div>
<aside class="md-panel" id="pe-rev" aria-labelledby="pe-rev-title" hidden>
  <div class="md-panel__head"><h2 id="pe-rev-title">Revisions</h2><button class="adm-iconbtn" type="button" data-rev-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="md-panel__body">
    <p class="pe-note"><?= icon('info') ?>Each save keeps the version before it (the last <?= EntityService::MAX_REVISIONS ?>). Restoring also keeps your current version, so it can be undone.</p>
    <ol class="rev" data-rev-list></ol>
  </div>
</aside>

<template id="pe-link-options">
  <option value="none">No link</option>
  <option value="wa">WhatsApp chat (pre-filled message)…</option>
  <option value="url">Custom web address…</option>
  <?php foreach ($links as $group => $opts): ?>
    <optgroup label="<?= e($group) ?>"><?php foreach ($opts as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></optgroup>
  <?php endforeach; ?>
</template>

<?= $this->partial('admin/partials/media-modal') ?>
