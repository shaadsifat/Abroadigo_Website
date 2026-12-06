<?php
/**
 * One admin form field with label, (i) tooltip, live counter and error (PLAN 11).
 * Expects: $field (definition), $value, $rule (field_rules entry or null), $name, $error
 */
$id = 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
$type = $field['type'];
$hasRule = is_array($rule);
$tipId = $id . '-tip';
$describedBy = trim(($hasRule ? $tipId . ' ' : '') . (!empty($field['help']) ? $id . '-help ' : '') . ($error ? $id . '-err' : ''));
$data = $hasRule ? sprintf(
    ' data-counter data-min="%d" data-max="%d" data-wmin="%d" data-wmax="%d" data-hard="%d"',
    $rule['chars'][0] ?? 0, $rule['chars'][1] ?? 0, $rule['words'][0] ?? 0, $rule['words'][1] ?? 0, $rule['max'] ?? 0
) : '';
$maxAttr = $hasRule && !empty($rule['max']) ? ' maxlength="' . (int) $rule['max'] . '"' : '';
if ($type === 'image') {
    echo $this->partial('admin/partials/image-field', ['field' => $field, 'name' => $name, 'value' => $value, 'error' => $error, 'id' => $id]);
    return;
}
?>
<div class="field<?= $error ? ' has-error' : '' ?><?= $type === 'bool' ? ' field--switch' : '' ?>">
  <?php if ($type === 'bool'): ?>
    <label class="switch" for="<?= e($id) ?>">
      <input type="checkbox" id="<?= e($id) ?>" name="<?= e($name) ?>" value="1"<?= $value ? ' checked' : '' ?><?= $describedBy ? ' aria-describedby="' . e($describedBy) . '"' : '' ?>>
      <span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>
      <span class="switch__text"><?= e($field['label']) ?></span>
    </label>
  <?php else: ?>
    <div class="field__labelrow">
      <label class="field__label" for="<?= e($id) ?>"><?= e($field['label']) ?></label>
      <?php if ($hasRule): ?>
        <span class="tip" data-tip-wrap>
          <button type="button" class="tip__btn" aria-label="About this field" aria-describedby="<?= e($tipId) ?>" aria-expanded="false"><?= icon('info') ?></button>
          <span class="tip__bubble" role="tooltip" id="<?= e($tipId) ?>">
            <strong><?= e($rule['label'] ?? $field['label']) ?></strong>
            <?php if (!empty($rule['chars'])): ?>Recommended: <b><?= (int) $rule['chars'][0] ?>–<?= (int) $rule['chars'][1] ?> characters</b>, <b><?= (int) $rule['words'][0] ?>–<?= (int) $rule['words'][1] ?> words</b><br><?php endif; ?>
            <?php if (!empty($rule['max'])): ?>Hard limit: <?= (int) $rule['max'] ?> characters<br><?php endif; ?>
            <?php if (!empty($rule['why'])): ?><span class="tip__why">Why: <?= e($rule['why']) ?></span><?php endif; ?>
            <?php if (!empty($rule['example'])): ?><span class="tip__ex">Example: “<?= e($rule['example']) ?>”</span><?php endif; ?>
          </span>
        </span>
      <?php endif; ?>
    </div>

    <?php if ($type === 'textarea'): ?>
      <textarea class="input" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="3"<?= $maxAttr . $data ?><?= $describedBy ? ' aria-describedby="' . e($describedBy) . '"' : '' ?><?= $error ? ' aria-invalid="true"' : '' ?>><?= e($value) ?></textarea>
    <?php elseif ($type === 'select'): ?>
      <div class="select">
        <select class="input" id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $describedBy ? ' aria-describedby="' . e($describedBy) . '"' : '' ?>>
          <?php foreach ($field['options'] as $optValue => $optLabel): ?>
            <option value="<?= e($optValue) ?>"<?= (string) $optValue === (string) $value ? ' selected' : '' ?>><?= e($optLabel) ?></option>
          <?php endforeach; ?>
        </select>
        <?= icon('chevrons-up-down', 'icon select__icon') ?>
      </div>
    <?php else:
        $inputType = match ($type) { 'email' => 'email', 'url' => 'url', 'number' => 'number', 'password' => 'password', default => 'text' }; ?>
      <input class="input" type="<?= $inputType ?>" id="<?= e($id) ?>" name="<?= e($name) ?>"
             value="<?= $type === 'password' ? '' : e($value) ?>"<?= $maxAttr . $data ?>
             <?= $type === 'password' ? 'autocomplete="new-password" placeholder="' . ($value ? '•••••••• (saved)' : '') . '"' : '' ?>
             <?= $describedBy ? 'aria-describedby="' . e($describedBy) . '"' : '' ?><?= $error ? ' aria-invalid="true"' : '' ?>>
    <?php endif; ?>
  <?php endif; ?>

  <div class="field__foot">
    <?php if ($error): ?>
      <p class="field__error" id="<?= e($id) ?>-err"><?= icon('circle-alert') ?><?= e($error) ?></p>
    <?php elseif (!empty($field['help'])): ?>
      <p class="field__help" id="<?= e($id) ?>-help"><?= e($field['help']) ?></p>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
    <?php if ($hasRule && $type !== 'bool'): ?><span class="counter" aria-live="off" data-counter-out></span><?php endif; ?>
  </div>
  <?php if ($error && !empty($field['help'])): ?><p class="field__help" id="<?= e($id) ?>-help"><?= e($field['help']) ?></p><?php endif; ?>
</div>
