<?php
/**
 * Editable list of links for Settings (type "links"): each row = a choice (e.g. platform) or a label, plus a link.
 * Rows can be added, removed and moved up/down; the order is the order on the site.
 * Expects: $field (key, label, help, choices?, max?, url_hint?), $value (array of rows), $error
 */
$rows = is_array($value) ? array_values($value) : [];
$choices = $field['choices'] ?? null;
$base = $field['key'];
$max = (int) ($field['max'] ?? 10);
$row = static function (array $r, string $i) use ($choices, $base): string {
    ob_start(); ?>
    <li class="ll__row" data-ll-row>
      <span class="ll__grip" aria-hidden="true"><?= icon('grip-vertical') ?></span>
      <?php if ($choices): ?>
        <select class="input ll__first" name="<?= e($base) ?>[<?= $i ?>][key]" aria-label="Platform">
          <?php foreach ($choices as $k => $lbl): ?><option value="<?= e($k) ?>"<?= ($r['key'] ?? '') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
        </select>
      <?php else: ?>
        <input class="input ll__first" name="<?= e($base) ?>[<?= $i ?>][label]" value="<?= e($r['label'] ?? '') ?>" placeholder="Link text" maxlength="40" aria-label="Link text">
      <?php endif; ?>
      <input class="input ll__url mono" name="<?= e($base) ?>[<?= $i ?>][url]" value="<?= e($r['url'] ?? '') ?>" placeholder="https://… or /page or #" maxlength="300" aria-label="Link">
      <span class="ll__btns">
        <button class="btn btn--ghost btn--icon btn--sm" type="button" data-ll-up aria-label="Move up"><?= icon('chevron-up') ?></button>
        <button class="btn btn--ghost btn--icon btn--sm" type="button" data-ll-down aria-label="Move down"><?= icon('chevron-down') ?></button>
        <button class="btn btn--ghost btn--icon btn--sm ll__del" type="button" data-ll-del aria-label="Remove"><?= icon('trash-2') ?></button>
      </span>
    </li>
    <?php return (string) ob_get_clean();
};
?>
<div class="field field--full ll<?= $error ? ' has-error' : '' ?>" data-ll data-ll-base="<?= e($base) ?>" data-ll-max="<?= $max ?>">
  <div class="field__labelrow"><span class="field__label"><?= e($field['label']) ?></span><span class="ll__count" data-ll-count><?= count($rows) ?> / <?= $max ?></span></div>
  <?php if (!empty($field['help'])): ?><p class="field__help"><?= e($field['help']) ?></p><?php endif; ?>
  <ol class="ll__list" data-ll-list>
    <?php foreach ($rows as $i => $r): ?><?= $row($r, (string) $i) ?><?php endforeach; ?>
  </ol>
  <p class="ll__empty" data-ll-empty<?= $rows ? ' hidden' : '' ?>>Nothing added yet. Empty lists are hidden on the site.</p>
  <input type="hidden" name="<?= e($base) ?>[__present]" value="1">
  <template data-ll-tpl><?= $row([], '__i__') ?></template>
  <button class="btn btn--secondary btn--sm" type="button" data-ll-add><?= icon('plus') ?><?= e($field['add_label'] ?? 'Add link') ?></button>
  <?php if ($error): ?><p class="field__error"><?= icon('circle-alert') ?><?= e($error) ?></p><?php endif; ?>
</div>
