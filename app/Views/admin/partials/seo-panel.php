<?php
/**
 * Shared SEO panel (PLAN 10.11): search + share fields, Google / share previews, checklist.
 * Vars: $seo (seoArray), $titleDefault (the title used when the meta title is empty), $ogHelp
 */
use App\Core\Auth;
?>
<div class="pe-seo">
  <div class="card pe-card" data-scope data-pe-scope="seo">
    <h2 class="pe-card__title">Search engines</h2>
    <div class="form-grid">
      <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'meta_title', 'label' => 'Meta title', 'type' => 'text', 'rule' => 'meta_title', 'help' => 'Leave empty to use “' . $titleDefault . '”.'], 'v' => $seo['meta_title']]) ?>
      <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'rule' => 'meta_description', 'help' => 'The grey text under the title on Google.'], 'v' => $seo['meta_description']]) ?>
      <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'focus_keyword', 'label' => 'Focus keyword', 'type' => 'text', 'rule' => 'short_text', 'help' => 'The search phrase this page should rank for, e.g. “study in Malaysia”. Used only by the checklist.'], 'v' => $seo['focus_keyword']]) ?>
      <div class="pe-robots">
        <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'robots_index', 'label' => 'Show this page on Google (index)', 'type' => 'toggle'], 'v' => $seo['robots_index']]) ?>
        <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'robots_follow', 'label' => 'Let Google follow its links (follow)', 'type' => 'toggle'], 'v' => $seo['robots_follow']]) ?>
      </div>
    </div>
    <h2 class="pe-card__title pe-card__title--gap">Social sharing</h2>
    <div class="form-grid">
      <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'og_title', 'label' => 'Share title', 'type' => 'text', 'rule' => 'og_title', 'help' => 'Leave empty to use the meta title.'], 'v' => $seo['og_title']]) ?>
      <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'og_description', 'label' => 'Share description', 'type' => 'textarea', 'rule' => 'og_description', 'help' => 'Leave empty to use the meta description.'], 'v' => $seo['og_description']]) ?>
      <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'og_media_id', 'label' => 'Share image', 'type' => 'image', 'slot' => 'og_image', 'help' => $ogHelp], 'v' => $seo['og_media_id']]) ?>
    </div>
    <details class="sec__adv pe-adv">
      <summary><?= icon('settings') ?>Advanced</summary>
      <div class="form-grid">
        <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'canonical_url', 'label' => 'Canonical URL', 'type' => 'text', 'help' => 'Only if this content also lives at another address. Leave empty normally.'], 'v' => $seo['canonical_url']]) ?>
        <?php if (Auth::hasRole('super_admin')): ?>
          <?= $this->partial('admin/partials/sf', ['f' => ['key' => 'schema_extra', 'label' => 'Extra schema (JSON-LD)', 'type' => 'textarea', 'help' => 'For experts. Must be valid JSON. Added to the page as structured data.'], 'v' => $seo['schema_extra']]) ?>
        <?php endif; ?>
      </div>
    </details>
  </div>

  <div class="pe-seo__side">
    <div class="card pe-card">
      <h2 class="pe-card__title">Google preview</h2>
      <div class="serp" aria-live="polite">
        <div class="serp__site"><span class="serp__fav"><img src="/assets/brand/favicon-32.png" alt="" width="18" height="18"></span><span><b data-serp-site></b><small data-serp-url></small></span></div>
        <p class="serp__title" data-serp-title></p>
        <p class="serp__desc" data-serp-desc></p>
      </div>
    </div>
    <div class="card pe-card">
      <h2 class="pe-card__title">Share preview <small>Facebook · WhatsApp · LinkedIn</small></h2>
      <div class="share">
        <div class="share__img" data-share-img><?= icon('image') ?></div>
        <div class="share__body"><small data-share-host></small><b data-share-title></b><p data-share-desc></p></div>
      </div>
    </div>
    <div class="card pe-card">
      <h2 class="pe-card__title">SEO checklist <span class="pe-score" data-pe-score>–</span></h2>
      <ul class="seo-check" data-seo-check></ul>
      <p class="pe-note"><?= icon('info') ?>Advice only — it never stops you saving.</p>
    </div>
  </div>
</div>
