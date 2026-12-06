<?php
$this->layout('admin/layout', [
    'title'       => $item['label'],
    'description' => $item['help'] ?? '',
    'active'      => $item['key'],
    'crumbs'      => [[$item['label'], null]],
]);
?>
<section class="card soon">
  <div class="soon__art" aria-hidden="true">
    <svg viewBox="0 0 240 140" width="240" height="140">
      <path d="M12 118 C 70 30, 150 140, 226 26" fill="none" stroke="#C9D8EC" stroke-width="2.5" stroke-dasharray="6 7" stroke-linecap="round" class="soon__path"/>
      <g class="soon__plane"><path d="M0 0 L22 7 L0 14 L4 7 Z" fill="#DC0D1D"/></g>
      <circle cx="12" cy="118" r="6" fill="#093561"/>
      <circle cx="226" cy="26" r="6" fill="#fff" stroke="#093561" stroke-width="2.5"/>
    </svg>
  </div>
  <span class="pill pill--info"><?= icon('clock') ?>Arrives in phase <?= (int) $item['phase'] ?></span>
  <h2><?= e($item['label']) ?> is on its way</h2>
  <p><?= e($item['help'] ?? '') ?> This screen is built in phase <?= (int) $item['phase'] ?> of the plan, so nothing here can be edited yet.</p>
  <a class="btn btn--secondary" href="<?= e(admin_url()) ?>"><?= icon('arrow-left') ?>Back to dashboard</a>
</section>
