<?php
/** Delete dialog: the admin types the exact name to confirm (nothing is deleted by one click). Vars: $def, $row */
?>
<dialog class="mdm mdm--sm" id="ent-del" aria-labelledby="ent-del-title">
  <form method="post" action="<?= e(admin_url($def['admin'] . '/' . $row['id'] . '/delete')) ?>" data-ent-del>
    <?= csrf_field() ?>
    <div class="mdm__head">
      <div><h2 id="ent-del-title">Delete “<?= e($row['name']) ?>”?</h2><p class="mdm__sub">This can’t be undone. Links to its page will show “not found”.</p></div>
      <button class="adm-iconbtn" type="button" data-dialog-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="mdm__pad form-grid">
      <div class="field">
        <div class="field__labelrow"><label class="field__label" for="ent-del-name">Type <b><?= e($row['name']) ?></b> to confirm</label></div>
        <input class="input" id="ent-del-name" name="confirm" autocomplete="off" data-expect="<?= e($row['name']) ?>">
      </div>
    </div>
    <div class="mdm__foot">
      <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
      <button class="btn btn--danger" type="submit" disabled data-ent-del-go><?= icon('trash-2') ?>Delete forever</button>
    </div>
  </form>
</dialog>
