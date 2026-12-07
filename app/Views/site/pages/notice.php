<?php
/**
 * Single notice (PLAN 6.12): title, date, type, body, optional image, attachment (name + size),
 * event box (date, time, place, "Remind me on WhatsApp"), share, previous / next.
 * Vars: $n, $att (attachment row), $expired
 */
use App\Core\Response;
use App\Services\Blog;

$this->layout('site/layout', ['bodyClass' => 'page-notice']);
$att ??= null;
$title = ptx($n['title']);
$url = url('/notices/' . $n['slug']);
[$prev, $next] = Blog::noticeNeighbours($n);
$isEvent = $n['type'] === 'event' && !empty($n['event_starts_at']);
$img = media_picture($n['image_media_id'] ? (int) $n['image_media_id'] : null, 'card_16x9', ['alt' => '', 'sizes' => '(max-width: 799px) 100vw, 760px']);
$evWhen = $isEvent ? date('l, j F Y \a\t g:i A', strtotime($n['event_starts_at'])) . ($n['event_ends_at'] ? ' - ' . date(date('Y-m-d', strtotime($n['event_ends_at'])) === date('Y-m-d', strtotime($n['event_starts_at'])) ? 'g:i A' : 'j F, g:i A', strtotime($n['event_ends_at'])) : '') : '';
$crumbs = [['Home', '/'], ['Notices', '/notices'], [$title, null]];
?>
<article class="notice-page">
  <header class="post-hero post-hero--notice">
    <div class="container container--narrow">
      <?= $this->partial('site/partials/breadcrumb', ['crumbs' => $crumbs]) ?>
      <p class="nrow__tags">
        <span class="ntype ntype--<?= e($n['type']) ?>"><?= e(Blog::NOTICE_TYPES[$n['type']] ?? 'General') ?></span>
        <?php if ($n['is_important'] && !$expired): ?><span class="nflag nflag--imp"><?= icon('circle-alert', 'icon icon--xs') ?>Important</span><?php endif; ?>
        <?php if ($expired): ?><span class="nflag"><?= icon('archive', 'icon icon--xs') ?>Archived</span><?php endif; ?>
      </p>
      <h1 class="post-hero__title"><?= e($title) ?></h1>
      <ul class="post-hero__facts" role="list">
        <li><?= icon('calendar', 'icon icon--xs') ?>Posted <time datetime="<?= e(date('c', strtotime((string) $n['published_at']))) ?>"><?= e(Blog::date($n['published_at'], 'j F Y')) ?></time></li>
        <?php if ($n['expires_at'] && !$expired): ?><li><?= icon('clock', 'icon icon--xs') ?>Valid until <?= e(Blog::date($n['expires_at'], 'j F Y')) ?></li><?php endif; ?>
      </ul>
    </div>
  </header>

  <div class="container container--narrow notice-body" data-js="<?= e(asset('js/article.js')) ?>">
    <?php if ($expired): ?><p class="alert-note"><?= icon('info', 'icon icon--sm') ?>This notice has expired and is kept for reference.</p><?php endif; ?>

    <?php if ($isEvent): ?>
      <div class="event-box">
        <time class="nrow__date nrow__date--lg" datetime="<?= e(date('c', strtotime($n['event_starts_at']))) ?>"><b><?= e(date('j', strtotime($n['event_starts_at']))) ?></b><span><?= e(date('M', strtotime($n['event_starts_at']))) ?></span></time>
        <div class="event-box__info">
          <p class="event-box__k">Event</p>
          <p class="event-box__when"><?= icon('clock', 'icon icon--sm') ?><?= e($evWhen) ?></p>
          <?php if (($loc = ptx($n['event_location'] ?? '')) !== ''): ?><p class="event-box__where"><?= icon('map-pin', 'icon icon--sm') ?><?= e($loc) ?></p><?php endif; ?>
        </div>
        <?php if (!$expired && strtotime((string) ($n['event_ends_at'] ?: $n['event_starts_at'])) > time()): ?>
          <?= wa_button('Remind me on WhatsApp', 'Hi Abroadigo, please remind me about “' . $title . '” on ' . date('j F', strtotime($n['event_starts_at'])) . '.', 'btn--sm', ['wa-ctx' => 'event']) ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($img !== ''): ?><figure class="notice-img"><?= $img ?></figure><?php endif; ?>
    <?php if (has_text($n['body'] ?? '')): [$nb] = Blog::article((string) $n['body']); ?><div class="prose"><?= $nb ?></div><?php endif; ?>

    <?php if ($att): $ext = strtoupper(pathinfo($att['original_name'], PATHINFO_EXTENSION)); ?>
      <a class="file-card" href="<?= e($att['path']) ?>" download="<?= e($att['original_name']) ?>" data-track="file_download">
        <span class="file-card__ic"><?= icon(str_starts_with($att['mime'], 'image/') ? 'image' : 'file-text') ?></span>
        <span class="file-card__t"><b><?= e($att['original_name']) ?></b><small><?= e($ext) ?> · <?= e($att['bytes'] >= 1048576 ? number_format($att['bytes'] / 1048576, 1) . ' MB' : max(1, (int) round($att['bytes'] / 1024)) . ' KB') ?></small></span>
        <span class="file-card__dl"><?= icon('download') ?>Download</span>
      </a>
    <?php endif; ?>

    <?= $this->partial('site/partials/share', ['url' => $url, 'title' => $title]) ?>

    <div class="notice-ask">
      <p><b>Questions about this notice?</b> Ask us on WhatsApp.</p>
      <?= wa_button('Chat on WhatsApp', 'Hi Abroadigo, I have a question about “' . $title . '”.', 'btn--sm', ['wa-ctx' => 'notice']) ?>
    </div>

    <nav class="prevnext" aria-label="More notices">
      <?php if ($prev): ?><a class="prevnext__a" href="/notices/<?= e($prev['slug']) ?>" rel="prev"><small><?= icon('arrow-left', 'icon icon--xs') ?>Older</small><span><?= e(ptx($prev['title'])) ?></span></a><?php else: ?><a class="prevnext__a" href="/notices"><small><?= icon('arrow-left', 'icon icon--xs') ?>Back</small><span>All notices</span></a><?php endif; ?>
      <?php if ($next): ?><a class="prevnext__a prevnext__a--next" href="/notices/<?= e($next['slug']) ?>" rel="next"><small>Newer<?= icon('arrow-right', 'icon icon--xs') ?></small><span><?= e(ptx($next['title'])) ?></span></a><?php endif; ?>
    </nav>
  </div>
</article>

<?php if ($isEvent): ?>
<script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Event', 'name' => $title, 'description' => ptx($n['excerpt'] ?? '') ?: null, 'url' => $url,
    'startDate' => date('c', strtotime($n['event_starts_at'])), 'endDate' => $n['event_ends_at'] ? date('c', strtotime($n['event_ends_at'])) : null,
    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode', 'eventStatus' => 'https://schema.org/EventScheduled',
    'location' => ($loc = ptx($n['event_location'] ?? '')) !== '' ? ['@type' => 'Place', 'name' => $loc, 'address' => $loc] : null,
    'organizer' => ['@type' => 'Organization', 'name' => (string) setting('general.site_name', 'Abroadigo Education'), 'url' => url('/')],
    'isAccessibleForFree' => true,
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<?php if (!empty($schemaExtra)): ?><script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= str_replace('</', '<\/', $schemaExtra) ?></script><?php endif; ?>
