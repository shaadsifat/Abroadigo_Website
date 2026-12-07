<?php
/**
 * One section-builder field (PLAN 10.4 "Fields in sections"). Recursive for repeaters.
 * Vars: $f (field definition), $v (value), $tpl (true inside a <template>: ids use the __UID__ token)
 * DOM contract read by page-editor.js: [data-f]=key, [data-ft]=type, [data-v]=value element, [data-scope]=object boundary.
 */
use App\Services\Sections;

$tpl ??= false;
$rules = Sections::rules();
$type = $f['type'];
$key = $f['key'];
$id = ($tpl ? '__UID__' : 'f') . bin2hex(random_bytes(4));
$rule = isset($f['rule']) ? ($rules[$f['rule']] ?? null) : null;
$tipId = $id . '-tip';
$req = !empty($f['required']);

$tip = static function (?array $rule, string $label, string $tipId): string {
    if (!$rule) {
        return '';
    }
    ob_start(); ?>
    <span class="tip" data-tip-wrap>
      <button type="button" class="tip__btn" aria-label="About this field" aria-describedby="<?= e($tipId) ?>" aria-expanded="false"><?= icon('info') ?></button>
      <span class="tip__bubble" role="tooltip" id="<?= e($tipId) ?>">
        <strong><?= e($rule['label'] ?? $label) ?></strong>
        <?php if (!empty($rule['rich'])): ?>
          Recommended: <b><?= (int) $rule['words'][0] ?>–<?= (int) $rule['words'][1] ?> words</b><br>
          <?php if (!empty($rule['max_words'])): ?>Upper limit: <?= (int) $rule['max_words'] ?> words<br><?php endif; ?>
          <?php if (!empty($rule['min_words'])): ?>Minimum: <?= (int) $rule['min_words'] ?> words<br><?php endif; ?>
        <?php else: ?>
          <?php if (!empty($rule['chars'])): ?>Recommended: <b><?= (int) $rule['chars'][0] ?>–<?= (int) $rule['chars'][1] ?> characters</b>, <b><?= (int) $rule['words'][0] ?>–<?= (int) $rule['words'][1] ?> words</b><br><?php endif; ?>
          <?php if (!empty($rule['max'])): ?>Hard limit: <?= (int) $rule['max'] ?> characters<br><?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($rule['why'])): ?><span class="tip__why">Why: <?= e($rule['why']) ?></span><?php endif; ?>
        <?php if (!empty($rule['example'])): ?><span class="tip__ex">Example: “<?= e($rule['example']) ?>”</span><?php endif; ?>
      </span>
    </span>
    <?php return (string) ob_get_clean();
};
$counterAttrs = static fn (?array $rule): string => $rule && empty($rule['rich']) ? sprintf(
    ' data-counter data-min="%d" data-max="%d" data-wmin="%d" data-wmax="%d" data-hard="%d" maxlength="%d"',
    $rule['chars'][0] ?? 0, $rule['chars'][1] ?? 0, $rule['words'][0] ?? 0, $rule['words'][1] ?? 0, $rule['max'] ?? 0, $rule['max'] ?? 0
) : '';
$label = $f['label'] . ($req ? ' <span class="req" aria-hidden="true">*</span>' : '');
$help = $f['help'] ?? null;
$when = !empty($f['when']) ? ' data-when="' . e($f['when'][0]) . '" data-when-is="' . e($f['when'][1]) . '"' : '';

// ---------------------------------------------------------------- image (shared partial)
if ($type === 'image') {
    echo $this->partial('admin/partials/image-field', [
        'field' => ['label' => $f['label'], 'slot' => $f['slot'], 'help' => $help], 'name' => '', 'value' => $v, 'error' => null, 'id' => $id,
        'wrapClass' => 'sf' . (!empty($f['half']) ? ' sf--half' : ''), 'wrapAttrs' => ' data-f="' . e($key) . '" data-ft="image"',
    ]);
    return;
}

// ---------------------------------------------------------------- repeater
if ($type === 'repeater'):
    $items = is_array($v) ? $v : [];
    $min = (int) ($f['min'] ?? 0);
    $max = (int) ($f['max'] ?? 50);
    $itemLabel = $f['item'] ?? 'Item';
    $blank = [];
    foreach ($f['fields'] as $sub) {
        $blank[$sub['key']] = match ($sub['type']) {
            'link' => Sections::emptyLink(), 'button' => ['label' => '', 'link' => Sections::emptyLink(), 'style' => 'primary'],
            'toggle' => (bool) ($sub['default'] ?? false), 'image' => null, 'repeater' => [],
            'select' => (string) ($sub['default'] ?? array_key_first($sub['options'])), default => '',
        };
    }
    $renderItem = function (array $item, int $n, bool $inTpl) use ($f, $itemLabel, $blank): string {
        ob_start(); ?>
        <li class="rep__item" data-scope>
          <div class="rep__bar">
            <button type="button" class="rep__grip" data-rep-grip aria-label="Drag to reorder"><?= icon('grip-vertical') ?></button>
            <span class="rep__num"><?= $inTpl ? '' : $n ?></span>
            <button type="button" class="rep__title" data-rep-toggle aria-expanded="true"><span data-rep-label><?= e($itemLabel) ?></span></button>
            <button type="button" class="adm-iconbtn adm-iconbtn--sm" data-rep-up aria-label="Move up"><?= icon('chevron-up') ?></button>
            <button type="button" class="adm-iconbtn adm-iconbtn--sm" data-rep-down aria-label="Move down"><?= icon('chevron-down') ?></button>
            <button type="button" class="adm-iconbtn adm-iconbtn--sm" data-rep-dup aria-label="Duplicate"><?= icon('copy') ?></button>
            <button type="button" class="adm-iconbtn adm-iconbtn--sm rep__del" data-rep-del aria-label="Remove"><?= icon('trash-2') ?></button>
          </div>
          <div class="rep__body">
            <?php foreach ($f['fields'] as $sub): ?>
              <?= $this->partial('admin/partials/sf', ['f' => $sub, 'v' => $item[$sub['key']] ?? $blank[$sub['key']], 'tpl' => $inTpl]) ?>
            <?php endforeach; ?>
          </div>
        </li>
        <?php return (string) ob_get_clean();
    };
    ?>
<div class="field sf rep" data-f="<?= e($key) ?>" data-ft="repeater" data-min="<?= $min ?>" data-max="<?= $max ?>" data-item="<?= e($itemLabel) ?>">
  <div class="rep__head">
    <span class="field__label"><?= e($f['label']) ?></span>
    <span class="rep__count" data-rep-count></span>
  </div>
  <ol class="rep__list" data-rep-list>
    <?php foreach ($items as $n => $item): ?><?= $renderItem((array) $item, $n + 1, $tpl) ?><?php endforeach; ?>
  </ol>
  <button type="button" class="rep__add" data-rep-add><?= icon('plus') ?>Add <?= e(strtolower($itemLabel)) ?></button>
  <template data-rep-tpl><?= $renderItem($blank, 0, true) ?></template>
</div>
<?php return; endif;

// ---------------------------------------------------------------- checks (multi-select pills)
if ($type === 'checks'):
    $sel = array_map('strval', is_array($v) ? $v : []); ?>
<fieldset class="field sf chk" data-f="<?= e($key) ?>" data-ft="checks">
  <legend class="field__label"><?= e($f['label']) ?></legend>
  <div class="chk__list">
    <?php foreach ($f['options'] as $ov => $ol): $cid = $id . '-' . preg_replace('/[^a-z0-9]/i', '', (string) $ov); ?>
      <label class="chk__item" for="<?= e($cid) ?>"><input type="checkbox" id="<?= e($cid) ?>" value="<?= e((string) $ov) ?>" data-chk<?= in_array((string) $ov, $sel, true) ? ' checked' : '' ?>><span><?= icon('check', 'icon chk__tick') ?><?= e($ol) ?></span></label>
    <?php endforeach; ?>
  </div>
  <?php if ($help): ?><div class="field__foot"><p class="field__help"><?= e($help) ?></p></div><?php endif; ?>
</fieldset>
<?php return; endif;

// ---------------------------------------------------------------- toggle
if ($type === 'toggle'): ?>
<div class="field field--switch sf" data-f="<?= e($key) ?>" data-ft="toggle">
  <label class="switch" for="<?= e($id) ?>">
    <input type="checkbox" id="<?= e($id) ?>" data-v value="1"<?= $v ? ' checked' : '' ?>>
    <span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>
    <span class="switch__text"><?= e($f['label']) ?></span>
  </label>
  <?php if ($help): ?><p class="field__help"><?= e($help) ?></p><?php endif; ?>
</div>
<?php return; endif; ?>
<div class="field sf sf--<?= e($type) ?><?= !empty($f['half']) ? ' sf--half' : '' ?>" data-f="<?= e($key) ?>" data-ft="<?= e($type) ?>"<?= $req ? ' data-required' : '' ?><?= $when ?>>
  <div class="field__labelrow">
    <?php if (in_array($type, ['text', 'textarea', 'select', 'datetime'], true)): ?>
      <label class="field__label" for="<?= e($id) ?>"><?= $label ?></label>
    <?php else: ?>
      <span class="field__label" id="<?= e($id) ?>-label"><?= $label ?></span>
    <?php endif; ?>
    <?= $tip($rule, $f['label'], $tipId) ?>
  </div>

  <?php switch ($type):
    case 'text': ?>
      <input class="input<?= !empty($f['mono']) ? ' mono' : '' ?>" type="text" id="<?= e($id) ?>" data-v value="<?= e((string) $v) ?>"<?= !empty($f['inputmode']) ? ' inputmode="' . e($f['inputmode']) . '"' : '' ?><?= !empty($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '' ?><?= $counterAttrs($rule) ?><?= $rule ? ' aria-describedby="' . e($tipId) . '"' : '' ?>>
      <?php break;
    case 'textarea': ?>
      <textarea class="input" id="<?= e($id) ?>" data-v rows="<?= (int) ($f['rows'] ?? 3) ?>"<?= !empty($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '' ?><?= $counterAttrs($rule) ?><?= $rule ? ' aria-describedby="' . e($tipId) . '"' : '' ?>><?= e((string) $v) ?></textarea>
      <?php break;
    case 'select': ?>
      <div class="select">
        <select class="input" id="<?= e($id) ?>" data-v>
          <?php foreach ($f['options'] as $ov => $ol): ?><option value="<?= e((string) $ov) ?>"<?= (string) $ov === (string) $v ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
        </select><?= icon('chevrons-up-down', 'icon select__icon') ?>
      </div>
      <?php break;
    case 'datetime':
      $dv = is_string($v) && $v !== '' ? \App\Services\EntityService::inputDateTime($v) : ''; ?>
      <div class="dtf">
        <input class="input" type="datetime-local" id="<?= e($id) ?>" data-v value="<?= e($dv) ?>" step="60">
        <button class="btn btn--ghost btn--sm" type="button" data-dt-clear<?= $dv === '' ? ' hidden' : '' ?>><?= icon('x') ?>Clear</button>
      </div>
      <?php break;
    case 'file':
      $file = $v ? \App\Core\DB::one('SELECT id, original_name, mime, bytes FROM files WHERE id = ?', [(int) $v]) : null; ?>
      <div class="filef" data-filef>
        <input type="hidden" data-v value="<?= $file ? (int) $file['id'] : '' ?>">
        <div class="filef__box<?= $file ? '' : ' is-empty' ?>" data-filef-box>
          <span class="filef__ico"><?= icon($file && str_starts_with($file['mime'], 'image/') ? 'image' : 'file-text') ?></span>
          <span class="filef__meta"><b data-filef-name><?= $file ? e($file['original_name']) : 'No file' ?></b><small data-filef-size><?= $file ? e(strtoupper(pathinfo($file['original_name'], PATHINFO_EXTENSION)) . ' · ' . number_format($file['bytes'] / 1048576, 2) . ' MB') : 'PDF, JPG, PNG or WebP · up to 10 MB' ?></small></span>
          <label class="btn btn--secondary btn--sm filef__up"><?= icon('upload') ?><span data-filef-btn><?= $file ? 'Replace' : 'Upload file' ?></span><input type="file" accept=".pdf,image/jpeg,image/png,image/webp,application/pdf" data-filef-input hidden></label>
          <button class="btn btn--ghost btn--sm" type="button" data-filef-remove<?= $file ? '' : ' hidden' ?>><?= icon('trash-2') ?>Remove</button>
        </div>
        <div class="filef__bar" data-filef-bar hidden><span></span></div>
      </div>
      <?php break;
    case 'richtext': $full = ($f['toolbar'] ?? '') === 'full'; ?>
      <div class="rt<?= $full ? ' rt--full' : '' ?>" data-rich<?= $full ? ' data-rich-full' : '' ?> data-wmin="<?= (int) ($rule['words'][0] ?? 0) ?>" data-wmax="<?= (int) ($rule['words'][1] ?? 0) ?>" data-maxw="<?= (int) ($rule['max_words'] ?? 0) ?>" role="group" aria-labelledby="<?= e($id) ?>-label">
        <div class="rt__toolbar">
          <span class="ql-formats"><button type="button" class="ql-header" value="2" aria-label="Heading 2"></button><button type="button" class="ql-header" value="3" aria-label="Heading 3"></button></span>
          <span class="ql-formats"><button type="button" class="ql-bold" aria-label="Bold"></button><button type="button" class="ql-italic" aria-label="Italic"></button><button type="button" class="ql-link" aria-label="Link"></button></span>
          <span class="ql-formats"><button type="button" class="ql-list" value="bullet" aria-label="Bullet list"></button><button type="button" class="ql-list" value="ordered" aria-label="Numbered list"></button><button type="button" class="ql-blockquote" aria-label="Quote"></button></span>
          <span class="ql-formats"><button type="button" class="rt__img" data-rt-image aria-label="Image from media library"><?= icon('image') ?></button><?php if ($full): ?><button type="button" class="ql-video" aria-label="YouTube video"></button><?php endif; ?><button type="button" class="ql-clean" aria-label="Clear formatting"></button></span>
          <?php if ($full): ?>
          <span class="ql-formats rt__more">
            <select class="ql-callout" aria-label="Callout box"><option selected></option><option value="tip">Tip box</option><option value="note">Note box</option><option value="warn">Warning box</option></select>
            <button type="button" class="rt__tbl" data-rt-table aria-label="Insert table" title="Insert table"><?= icon('layout-grid') ?></button>
            <button type="button" class="rt__tbl" data-rt-row aria-label="Add table row" title="Add row below"><?= icon('plus') ?>Row</button>
            <button type="button" class="rt__tbl" data-rt-col aria-label="Add table column" title="Add column right"><?= icon('plus') ?>Col</button>
            <button type="button" class="rt__tbl" data-rt-deltable aria-label="Delete table" title="Delete table"><?= icon('trash-2') ?></button>
          </span>
          <?php endif; ?>
        </div>
        <div class="rt__editor"></div>
        <textarea data-v hidden><?= e((string) $v) ?></textarea>
      </div>
      <?php break;
    case 'icon': ?>
      <div class="iconf">
        <button type="button" class="iconf__btn" data-icon-pick aria-labelledby="<?= e($id) ?>-label">
          <span class="iconf__swatch" data-icon-swatch><?= $v ? icon((string) $v) : icon('plus') ?></span>
          <span class="iconf__name" data-icon-name><?= $v ? e((string) $v) : 'Choose icon' ?></span>
        </button>
        <input type="hidden" data-v value="<?= e((string) $v) ?>">
      </div>
      <?php break;
    case 'link': ?>
      <?= $this->partial('admin/partials/link-control', ['link' => is_array($v) ? $v : Sections::emptyLink(), 'id' => $id]) ?>
      <?php break;
    case 'button':
      $b = is_array($v) ? $v : ['label' => '', 'link' => Sections::emptyLink(), 'style' => 'primary'];
      $br = $rules['button_label']; ?>
      <div class="btnf">
        <div class="btnf__row">
          <div class="btnf__label">
            <label class="sr-only" for="<?= e($id) ?>-l">Button label</label>
            <input class="input" type="text" id="<?= e($id) ?>-l" data-b="label" placeholder="Button label" value="<?= e((string) ($b['label'] ?? '')) ?>"<?= $counterAttrs($br) ?>>
          </div>
          <div class="select btnf__style">
            <label class="sr-only" for="<?= e($id) ?>-s">Button style</label>
            <select class="input" id="<?= e($id) ?>-s" data-b="style">
              <?php foreach (Sections::BUTTON_STYLES as $sv => $sl): ?><option value="<?= e($sv) ?>"<?= ($b['style'] ?? 'primary') === $sv ? ' selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?>
            </select><?= icon('chevrons-up-down', 'icon select__icon') ?>
          </div>
        </div>
        <?= $this->partial('admin/partials/link-control', ['link' => is_array($b['link'] ?? null) ? $b['link'] : Sections::emptyLink(), 'id' => $id . '-k']) ?>
      </div>
      <?php break;
  endswitch; ?>

  <div class="field__foot">
    <?php if ($help): ?><p class="field__help"><?= e($help) ?></p><?php else: ?><span></span><?php endif; ?>
    <?php if ($rule || $type === 'button'): ?><span class="counter" aria-live="off" data-counter-out></span><?php endif; ?>
  </div>
</div>
