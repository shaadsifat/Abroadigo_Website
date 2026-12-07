<?php
/** "Find your university" call to action: text + button to the university list, and a grid of university logos.
 *  Vars: $unis (rows with id, slug, name, logo_media_id), $url (university list link, may carry a filter), $wa (WhatsApp text). */
if (empty($unis)) { return; }
?>
<section class="section lvp-unis" aria-labelledby="h-lvp-unis">
  <div class="container">
    <div class="lvp-unis__box" data-reveal>
      <div class="lvp-unis__text">
        <p class="eyebrow">Find your university</p>
        <h2 id="h-lvp-unis"><?= count($unis) ?> universities in Malaysia, one shortlist made for you.</h2>
        <p>Compare locations, study levels and fields, then let a counsellor help you choose. It takes a minute to start.</p>
        <div class="btn-row"><a class="btn btn-primary" href="<?= e($url) ?>" data-magnetic>Explore universities<?= icon('arrow-right', 'icon btn__arrow') ?></a><?= wa_button('Ask which fits me', $wa, '', ['wa-ctx' => 'uni-cta']) ?></div>
      </div>
      <ul class="lvp-logos" role="list" aria-label="Universities on this site">
        <?php foreach (array_slice($unis, 0, 12) as $u): $lg = !empty($u['logo_media_id']) ? media_picture((int) $u['logo_media_id'], 'uni_logo', ['alt' => $u['name'], 'sizes' => '120px', 'loading' => 'lazy']) : ''; ?>
          <li><a href="/universities/<?= e($u['slug']) ?>" title="<?= e($u['name']) ?>"><?= $lg !== '' ? $lg : '<span class="monogram">' . e(\App\Services\SiteData::monogram($u)) . '</span>' ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
