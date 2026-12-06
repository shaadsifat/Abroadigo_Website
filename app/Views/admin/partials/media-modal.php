<?php
/**
 * Media picker + crop modal (PLAN 12.2, 13). Included once on any admin screen that has
 * image fields; media.js drives it. Slot rules are passed as JSON.
 */
use App\Services\ImageService;

$rules = require base_path('app/config/field_rules.php');
$slotsJson = [];
foreach (ImageService::slots() as $id => $s) {
    $slotsJson[$id] = [
        'label' => $s['label'], 'ratio' => $s['ratio'], 'min' => $s['min'], 'rec' => $s['rec'],
        'widths' => $s['widths'], 'kind' => $s['kind'], 'tip' => $s['tip'] ?? null, 'people' => !empty($s['people']),
        'mobile' => $s['mobile'] ?? null,
    ];
}
?>
<script type="application/json" id="md-rules"><?= json_encode(array_intersect_key($rules, array_flip(['alt_text', 'image_title', 'image_caption', 'image_credit'])), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script type="application/json" id="md-slots"><?= json_encode($slotsJson, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<dialog class="mdm" id="md-picker" aria-labelledby="md-picker-title">
  <div class="mdm__head">
    <div>
      <h2 id="md-picker-title">Choose an image</h2>
      <p class="mdm__sub" id="md-picker-sub"></p>
    </div>
    <button class="adm-iconbtn" type="button" data-mdm-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <div class="mdm__bar">
    <label class="toolbar__search"><?= icon('search') ?><span class="sr-only">Search</span><input class="input" type="search" id="md-picker-q" placeholder="Search…"></label>
    <button class="btn btn--secondary btn--sm" type="button" id="md-picker-upload"><?= icon('upload') ?>Upload new</button>
    <input type="file" id="md-picker-file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" hidden>
  </div>
  <div class="mdm__body"><div class="md-grid md-grid--picker" id="md-picker-grid"></div></div>
</dialog>

<dialog class="mdm mdm--crop" id="md-crop" aria-labelledby="md-crop-title">
  <div class="mdm__head">
    <div>
      <h2 id="md-crop-title">Crop image</h2>
      <p class="mdm__sub" id="md-crop-sub"></p>
    </div>
    <button class="adm-iconbtn" type="button" data-mdm-close aria-label="Close"><?= icon('x') ?></button>
  </div>
  <div class="crop">
    <div class="crop__stage">
      <div class="crop__tabs" role="tablist" id="md-crop-tabs" hidden>
        <button type="button" role="tab" class="crop__tab is-on" data-crop-tab="desktop" aria-selected="true"></button>
        <button type="button" role="tab" class="crop__tab" data-crop-tab="mobile" aria-selected="false"></button>
      </div>
      <div class="crop__canvas"><img id="md-crop-img" alt=""></div>
      <div class="crop__tools">
        <label class="crop__zoom"><?= icon('search', 'icon') ?><span class="sr-only">Zoom</span><input type="range" id="md-crop-zoom" min="0" max="100" value="0"></label>
        <button class="btn btn--secondary btn--sm" type="button" data-crop="fill">Fill</button>
        <button class="btn btn--secondary btn--sm" type="button" data-crop="center">Centre</button>
        <button class="btn btn--ghost btn--sm" type="button" data-crop="focal"><?= icon('circle-dot') ?>Set focal point</button>
      </div>
    </div>
    <div class="crop__side">
      <div class="crop__info" id="md-crop-info"></div>
      <div class="crop__warn" id="md-crop-warn" role="alert" hidden><?= icon('triangle-alert') ?><span></span></div>
      <div class="crop__preview">
        <p class="crop__label">Preview</p>
        <div class="crop__previews"><div class="crop__pv crop__pv--d"><span>Desktop</span></div><div class="crop__pv crop__pv--m" hidden><span>Mobile</span></div></div>
      </div>
      <?= $this->partial('admin/partials/field', [
          'field' => ['type' => 'textarea', 'label' => 'Alt text (required)', 'help' => 'One sentence: what the image shows.'],
          'name' => 'md_crop_alt', 'value' => '', 'rule' => $rules['alt_text'], 'error' => null,
      ]) ?>
      <label class="check"><input type="checkbox" id="md-crop-deco"><span class="check__box"></span>Decorative (no alt text needed)</label>
      <div class="crop__actions">
        <button class="btn btn--secondary" type="button" data-mdm-back>Back</button>
        <button class="btn btn--primary" type="button" id="md-crop-save"><?= icon('check') ?>Use this crop</button>
      </div>
    </div>
  </div>
</dialog>
