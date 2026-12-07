<?php
/** /events (PLAN 19.9): upcoming events (notices of type "event") with "Remind me on WhatsApp", past events archive, Event schema. */
use App\Core\Response;
use App\Services\Blog;

$up = Blog::events(true);
$past = !empty($d['show_past']) ? Blog::events(false, 12) : [];
$ld = [];
?>
<?= $this->partial('site/sections/_open', ['extra' => 'events-sec section--tight']) ?>
  <div class="container container--mid">
    <?php if ($up): ?>
      <h2 class="events-h">Upcoming</h2>
      <ol class="events" role="list">
        <?php foreach ($up as $ev):
          $t = ptx($ev['title']); $s = strtotime($ev['event_starts_at']); $loc = ptx($ev['event_location'] ?? '');
          $ld[] = array_filter(['@type' => 'Event', 'name' => $t, 'startDate' => date('c', $s), 'endDate' => $ev['event_ends_at'] ? date('c', strtotime($ev['event_ends_at'])) : null,
              'url' => url('/notices/' . $ev['slug']), 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode', 'eventStatus' => 'https://schema.org/EventScheduled',
              'location' => $loc !== '' ? ['@type' => 'Place', 'name' => $loc, 'address' => $loc] : null, 'description' => ptx($ev['excerpt'] ?? '') ?: null,
              'organizer' => ['@type' => 'Organization', 'name' => (string) setting('general.site_name', 'Abroadigo Education'), 'url' => url('/')], 'isAccessibleForFree' => true]); ?>
          <li class="event" data-reveal>
            <time class="nrow__date nrow__date--lg" datetime="<?= e(date('c', $s)) ?>"><b><?= e(date('j', $s)) ?></b><span><?= e(date('M', $s)) ?></span><small><?= e(date('D', $s)) ?></small></time>
            <div class="event__main">
              <h3 class="event__t"><a href="/notices/<?= e($ev['slug']) ?>"><?= e($t) ?></a></h3>
              <p class="event__facts"><span><?= icon('clock', 'icon icon--xs') ?><?= e(date('g:i A', $s)) ?><?= $ev['event_ends_at'] ? ' - ' . e(date('g:i A', strtotime($ev['event_ends_at']))) : '' ?></span><?php if ($loc !== ''): ?><span><?= icon('map-pin', 'icon icon--xs') ?><?= e($loc) ?></span><?php endif; ?></p>
              <?php if (($ex = ptx($ev['excerpt'] ?? '')) !== ''): ?><p class="event__ex"><?= e($ex) ?></p><?php endif; ?>
            </div>
            <div class="event__cta">
              <?= wa_button('Remind me', 'Hi Abroadigo, please remind me about “' . $t . '” on ' . date('j F', $s) . '.', 'btn--sm', ['wa-ctx' => 'event']) ?>
              <a class="link-arrow" href="/notices/<?= e($ev['slug']) ?>">Details <?= icon('arrow-right') ?></a>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?>
      <div class="blog-empty"><span class="icon-circle"><?= icon('calendar') ?></span><h2>No upcoming events right now</h2><p>We run free info sessions through the year. Ask us on WhatsApp to hear about the next one.</p><?= wa_button('Tell me about the next event', 'Hi Abroadigo, please tell me about your next info session.', 'btn--sm', ['wa-ctx' => 'events-empty']) ?></div>
    <?php endif; ?>

    <?php if ($past): ?>
      <h2 class="events-h events-h--past">Past events</h2>
      <ul class="events-past" role="list">
        <?php foreach ($past as $ev): $s = strtotime($ev['event_starts_at']); ?>
          <li><time datetime="<?= e(date('Y-m-d', $s)) ?>"><?= e(date('j M Y', $s)) ?></time><a href="/notices/<?= e($ev['slug']) ?>"><?= e(ptx($ev['title'])) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
  <?php if ($ld): ?><script type="application/ld+json" nonce="<?= e(Response::nonce()) ?>"><?= json_encode(['@context' => 'https://schema.org', '@graph' => $ld], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script><?php endif; ?>
</section>
