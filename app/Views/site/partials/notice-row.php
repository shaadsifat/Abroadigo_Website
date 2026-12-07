<?php
/** One notice in the list (PLAN 6.12): date block, title, type badge, New / pinned / important, 1-line excerpt. Var: $n, $h */
use App\Services\Blog;

$h ??= 'h2';
$ts = strtotime((string) $n['published_at']);
$expired = Blog::isExpired($n);
?>
<li class="nrow<?= $n['is_pinned'] && !$expired ? ' is-pinned' : '' ?><?= $expired ? ' is-archived' : '' ?>">
  <time class="nrow__date" datetime="<?= e(date('Y-m-d', $ts)) ?>"><b><?= e(date('j', $ts)) ?></b><span><?= e(date('M', $ts)) ?></span><small><?= e(date('Y', $ts)) ?></small></time>
  <div class="nrow__main">
    <p class="nrow__tags">
      <span class="ntype ntype--<?= e($n['type']) ?>"><?= e(Blog::NOTICE_TYPES[$n['type']] ?? 'General') ?></span>
      <?php if ($n['is_pinned'] && !$expired): ?><span class="nflag nflag--pin"><?= icon('pin', 'icon icon--xs') ?>Pinned</span><?php endif; ?>
      <?php if ($n['is_important'] && !$expired): ?><span class="nflag nflag--imp"><?= icon('circle-alert', 'icon icon--xs') ?>Important</span><?php endif; ?>
      <?php if (!$expired && Blog::isNew($n['published_at'])): ?><span class="nflag nflag--new">New</span><?php endif; ?>
      <?php if ($n['type'] === 'event' && $n['event_starts_at']): ?><span class="nflag"><?= icon('calendar', 'icon icon--xs') ?><?= e(date('j M, g:i A', strtotime($n['event_starts_at']))) ?></span><?php endif; ?>
      <?php if (!empty($n['attachment_file_id'])): ?><span class="nflag"><?= icon('file-text', 'icon icon--xs') ?>File</span><?php endif; ?>
    </p>
    <<?= $h ?> class="nrow__title"><a href="/notices/<?= e($n['slug']) ?>"><?= e(ptx($n['title'])) ?></a></<?= $h ?>>
    <?php if (($ex = ptx($n['excerpt'] ?? '')) !== ''): ?><p class="nrow__ex"><?= e($ex) ?></p><?php endif; ?>
  </div>
  <span class="nrow__go" aria-hidden="true"><?= icon('arrow-right') ?></span>
</li>
