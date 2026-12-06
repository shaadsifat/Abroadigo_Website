<?php
/**
 * Link picker (PLAN 10.4): internal page · site section · custom URL · WhatsApp with custom text.
 * Options are filled by page-editor.js from the shared <template id="pe-link-options">.
 * Vars: $link (normalised link array), $id
 */
$target = match ($link['type'] ?? 'none') {
    'page' => 'page:' . (int) $link['page'],
    'path' => 'path:' . $link['path'],
    'url'  => 'url',
    'wa'   => 'wa',
    default => 'none',
};
?>
<div class="linkf" data-linkf>
  <div class="select linkf__target">
    <label class="sr-only" for="<?= e($id) ?>-t">Link to</label>
    <select class="input" id="<?= e($id) ?>-t" data-l="target" data-value="<?= e($target) ?>"><option value="<?= e($target) ?>">…</option></select>
    <?= icon('chevrons-up-down', 'icon select__icon') ?>
  </div>
  <div class="linkf__extra" data-l-for="url"<?= $target === 'url' ? '' : ' hidden' ?>>
    <label class="sr-only" for="<?= e($id) ?>-u">Web address</label>
    <input class="input" type="url" id="<?= e($id) ?>-u" data-l="url" placeholder="https://… or /page" value="<?= e((string) ($link['url'] ?? '')) ?>" maxlength="500">
  </div>
  <div class="linkf__extra" data-l-for="wa"<?= $target === 'wa' ? '' : ' hidden' ?>>
    <label class="sr-only" for="<?= e($id) ?>-w">WhatsApp message</label>
    <input class="input" type="text" id="<?= e($id) ?>-w" data-l="text" placeholder="Pre-filled message (leave empty for the default)" value="<?= e((string) ($link['text'] ?? '')) ?>" maxlength="200">
  </div>
  <label class="check linkf__tab" data-l-for="url page path"<?= in_array($target, ['none', 'wa'], true) ? ' hidden' : '' ?>><input type="checkbox" data-l="new_tab"<?= !empty($link['new_tab']) ? ' checked' : '' ?>><span class="check__box"><?= icon('check') ?></span>Open in a new tab</label>
</div>
