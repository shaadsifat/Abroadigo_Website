<?php
/**
 * Compare universities (PLAN 19.9): up to 3 side by side. Picks come from ?u=a,b,c (shareable,
 * works without JS); "Add to compare" on cards fills it via sessionStorage (compare.js).
 */
use App\Services\Catalog;
use App\Services\EntityService;

$raw = $_GET['u'] ?? '';
$slugs = is_array($raw) ? $raw : explode(',', (string) $raw);
$rows = Catalog::compare(array_map('strval', $slugs));
$all = Catalog::universities();
$months = EntityService::MONTHS;
$names = array_column($rows, 'name');
$wa = $names ? 'Hi Abroadigo, please help me compare ' . (count($names) > 1 ? implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names) : $names[0]) . '.' : null;
$val = static fn ($v) => $v !== null && $v !== '' && $v !== [] ? $v : null;
$facts = [
    ['map-pin', 'Location', static fn ($u) => trim(implode(', ', array_filter([$u['city'], $u['state'] !== $u['city'] ? $u['state'] : '', ($u['country'] ?? '') ?: 'Malaysia'])))],
    ['building-2', 'Type', static fn ($u) => $val($u['institution_type'])],
    ['calendar', 'Established', static fn ($u) => $val($u['established_year'])],
    ['layers', 'Study levels', static fn ($u) => $u['level_names'] ? implode(', ', $u['level_names']) : null],
    ['compass', 'Fields', static fn ($u) => $u['field_names'] ? implode(', ', $u['field_names']) : null],
    ['calendar-days', 'Intakes', static fn ($u) => $u['intake_list'] ? implode(', ', array_unique(array_map(static fn ($i) => $months[$i['month']] ?? '', $u['intake_list']))) : null],
    ['sparkles', 'Facilities', static fn ($u) => $u['facility_list'] ? implode(', ', array_column($u['facility_list'], 'label')) : null],
    ['list-ordered', 'Programmes listed', static fn ($u) => $u['programme_count'] ? (string) $u['programme_count'] : null],
    ['wallet', 'Fees', static fn ($u) => ($u['fee_note'] ?? '') !== '' ? html_entity_decode(pt($u['fee_note']), ENT_QUOTES) : 'Ask us for current fees'],
];
?>
<?= $this->partial('site/sections/_open', ['extra' => 'section--tight cmp-sec']) ?>
  <div class="container" data-js="<?= e(asset('js/compare.js')) ?>">
    <form class="cmp-pick" method="get" action="/compare" data-cmp-form>
      <?php for ($i = 0; $i < 3; $i++): $cur = $rows[$i]['slug'] ?? ''; ?>
        <label class="cmp-pick__slot">
          <span class="cmp-pick__n"><?= $i + 1 ?></span><span class="sr-only">University <?= $i + 1 ?></span>
          <select name="u[]" data-cmp-sel>
            <option value=""><?= $i === 0 ? 'Choose a university' : 'Add another (optional)' ?></option>
            <?php foreach ($all as $u): ?><option value="<?= e($u['slug']) ?>"<?= $u['slug'] === $cur ? ' selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
      <?php endfor; ?>
      <button class="btn btn-primary" type="submit" data-cmp-submit><?= icon('git-compare') ?>Compare</button>
    </form>

    <?php if (!$rows): ?>
      <div class="cmp-empty">
        <span class="icon-circle"><?= icon('git-compare') ?></span>
        <p><?= e($d['empty_text']) ?></p>
        <a class="link-arrow" href="/universities">Browse universities <?= icon('arrow-right') ?></a>
      </div>
    <?php else: ?>
      <div class="cmp-scroll" tabindex="0" role="region" aria-label="Comparison table">
        <table class="cmp-table" style="--cols:<?= count($rows) ?>">
          <thead>
            <tr>
              <td class="cmp-table__corner"></td>
              <?php foreach ($rows as $u): $logo = media_picture($u['logo_media_id'] ? (int) $u['logo_media_id'] : null, 'uni_logo', ['alt' => '', 'sizes' => '52px']); ?>
                <th scope="col">
                  <span class="monogram<?= $logo !== '' ? ' monogram--logo' : '' ?>"><?= $logo !== '' ? $logo : e($u['monogram']) ?></span>
                  <a class="cmp-table__name" href="/universities/<?= e($u['slug']) ?>"><?= e($u['name']) ?></a>
                  <a class="cmp-table__rm" href="/compare?u=<?= e(implode(',', array_diff(array_column($rows, 'slug'), [$u['slug']]))) ?>" data-cmp-rm="<?= e($u['slug']) ?>"><?= icon('x', 'icon icon--sm') ?>Remove</a>
                </th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($facts as [$ic, $label, $fn]): ?>
              <tr>
                <th scope="row"><?= icon($ic, 'icon icon--sm') ?><?= e($label) ?></th>
                <?php foreach ($rows as $u): $v = $fn($u); ?><td><?= $v !== null ? e($v) : '<span class="muted">—</span>' ?></td><?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
            <tr>
              <th scope="row"><?= icon('globe', 'icon icon--sm') ?>Website</th>
              <?php foreach ($rows as $u): ?><td><?php if ($u['official_url']): ?><a href="<?= e($u['official_url']) ?>" target="_blank" rel="noopener nofollow"><?= e(preg_replace('#^https?://(www\.)?|/$#', '', $u['official_url'])) ?></a><?php else: ?><span class="muted">—</span><?php endif; ?></td><?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="cmp-cta">
        <p><b>Still deciding?</b> A counsellor can compare entry requirements, fees and intakes for your results.</p>
        <?= wa_button('Ask about these on WhatsApp', $wa, 'btn--lg', ['wa-ctx' => 'compare']) ?>
      </div>
    <?php endif; ?>
    <?php if ($d['footnote'] !== ''): ?><p class="disclaimer"><?= icon('info', 'icon icon--sm') ?><?= e($d['footnote']) ?></p><?php endif; ?>
  </div>
</section>
