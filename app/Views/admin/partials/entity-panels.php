<?php
/**
 * The non-SEO tabs of an entity editor (universities, levels, fields), one <section> per tab.
 * Vars: $def (EntityService def), $p (page state: field values), $row (db row)
 * Rendered inside [data-pe-scope="page"], so page-editor.js collects every field as state.page.
 */
$baseUrl = rtrim((string) setting('general.base_url', config('app.url')), '/');
$host = preg_replace('#^https?://#', '', $baseUrl);
$first = array_key_first($def['tabs']);
foreach ($def['tabs'] as $key => $tab): ?>
  <section class="pe-panel" id="pe-p-<?= e($key) ?>" role="tabpanel" aria-labelledby="pe-tab-<?= e($key) ?>"<?= $key === $first ? '' : ' hidden' ?>>
    <?php if (!empty($tab['csv'])): ?>
      <div class="card pe-card ent-csv">
        <div class="ent-csv__text">
          <span class="ent-csv__icon"><?= icon('file-text') ?></span>
          <div><b>Import or export programmes</b><p>A CSV file with the columns <code>name, level, field, duration, note</code>. Level and field must match the names used on this site (e.g. “Bachelor's”, “Computing &amp; Technology”).</p></div>
        </div>
        <div class="ent-csv__btns">
          <label class="btn btn--secondary btn--sm ent-csv__pick"><?= icon('upload') ?>Import CSV<input type="file" accept=".csv,text/csv" data-csv-import hidden></label>
          <a class="btn btn--ghost btn--sm" href="<?= e(admin_url($def['admin'] . '/' . $row['id'] . '/programmes-csv')) ?>" data-csv-export><?= icon('download') ?>Export saved list</a>
        </div>
      </div>
    <?php endif; ?>
    <div class="card pe-card">
      <div class="form-grid ent-grid">
        <?php foreach ($tab['fields'] as $f):
            if ($f['type'] === 'slug'):
              $live = \App\Services\EntityService::isLive($def, $row); ?>
              <div class="field sf" data-f="slug" data-ft="text">
                <div class="field__labelrow"><label class="field__label" for="ent-slug">Address (slug)</label>
                  <span class="tip" data-tip-wrap><button type="button" class="tip__btn" aria-label="About this field" aria-describedby="ent-slug-tip" aria-expanded="false"><?= icon('info') ?></button>
                    <span class="tip__bubble" role="tooltip" id="ent-slug-tip"><strong>URL slug</strong>Recommended: <b>3–60 characters</b>, <b>1–7 words</b> (hyphenated)<br>Hard limit: 160 characters<br><span class="tip__why">Why: short, readable addresses rank and share better. Lowercase a–z, 0–9 and hyphens only.</span><span class="tip__ex">Example: “<?= e($row['slug']) ?>”</span></span></span>
                </div>
                <div class="input-prefix">
                  <span class="input-prefix__pre"><?= e($host . '/' . $def['public']) ?></span>
                  <input class="input mono" id="ent-slug" data-v value="<?= e((string) ($p['slug'] ?? $row['slug'])) ?>" maxlength="160" data-counter data-min="3" data-max="60" data-wmin="1" data-wmax="7" data-hard="160" pattern="[a-z0-9]+(-[a-z0-9]+)*">
                </div>
                <div class="field__foot">
                  <p class="field__help"><?= $live ? 'Changing it keeps old links working with an automatic redirect.' : 'Set it before publishing.' ?></p>
                  <span class="counter" data-counter-out></span>
                </div>
              </div>
            <?php else: ?>
              <?= $this->partial('admin/partials/sf', ['f' => $f, 'v' => $p[$f['key']] ?? null]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endforeach; ?>
