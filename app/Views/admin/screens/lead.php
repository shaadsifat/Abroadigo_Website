<?php
/** One lead (PLAN 10.9). Vars: $lead, $notes, $statuses, $reply */
$l = $lead;
$this->layout('admin/layout', [
    'title' => $l['full_name'],
    'description' => 'Received ' . date('j M Y, H:i', strtotime($l['created_at'])) . ($l['source_url'] ? ' from ' . ($l['source_url'] === '/' ? 'the home page' : 'the page ' . $l['source_url']) : ''),
    'active' => 'leads',
    'crumbs' => [['Leads', admin_url('leads')], [$l['full_name'], null]],
]);
[$sl, $sc] = $statuses[$l['status']] ?? [$l['status'], 'pill--grey'];
$rows = [
    ['WhatsApp', $l['whatsapp_e164'], true], ['Email', $l['email'], true],
    ['Study level', $l['level_name'] ?: ($l['level_id'] ? '' : 'Not sure yet'), false], ['Subject area', $l['field_name'], false],
    ['Course', $l['course_text'], false], ['University', $l['uni_name'], false], ['Start time', $l['intake'], false],
    ['Form', $l['form_type'] === 'quick' ? 'Quick enquiry' : 'Consultation form', false],
    ['Consent', $l['consent_at'] ? 'Agreed to WhatsApp contact on ' . date('j M Y', strtotime($l['consent_at'])) : 'Yes (sent with the form)', false],
];
$utm = json_decode((string) $l['utm'], true) ?: [];
?>
<?php $this->start('actions'); ?>
  <a class="btn btn--whatsapp" href="<?= e($reply) ?>" target="_blank" rel="noopener"><?= brand_icon('whatsapp') ?>Reply on WhatsApp</a>
<?php $this->stop(); ?>

<div class="lead-grid">
  <section class="card">
    <header class="card__head card__head--bordered"><div><h2 class="card__title">Details</h2><p class="card__sub"><span class="pill <?= $sc ?>"><?= e($sl) ?></span></p></div></header>
    <dl class="lead-dl">
      <?php foreach ($rows as [$k, $v, $mono]): if ((string) $v === '') { continue; } ?>
        <div><dt><?= e($k) ?></dt><dd<?= $mono ? ' class="mono"' : '' ?>><?php if ($k === 'Email'): ?><a href="mailto:<?= e($v) ?>"><?= e($v) ?></a><?php else: ?><?= e($v) ?><?php endif; ?></dd></div>
      <?php endforeach; ?>
      <?php if (trim((string) $l['message']) !== ''): ?><div class="lead-dl__wide"><dt>Message</dt><dd><?= nl2br(e($l['message'])) ?></dd></div><?php endif; ?>
      <?php if ($utm): ?><div class="lead-dl__wide"><dt>Campaign</dt><dd class="mono"><?= e(implode(' · ', array_map(static fn ($k, $v) => "$k=$v", array_keys($utm), $utm))) ?></dd></div><?php endif; ?>
    </dl>
  </section>

  <aside class="lead-side">
    <section class="card">
      <header class="card__head card__head--bordered"><h2 class="card__title">Status</h2></header>
      <form class="card__pad" method="post" action="<?= e(admin_url('leads/' . $l['id'] . '/status')) ?>">
        <?= csrf_field() ?>
        <label class="sr-only" for="lead-status">Status</label>
        <select class="input" id="lead-status" name="status">
          <?php foreach ($statuses as $sv => [$slabel]): ?><option value="<?= e($sv) ?>"<?= $sv === $l['status'] ? ' selected' : '' ?>><?= e($slabel) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn--primary btn--block" type="submit" style="margin-top:12px"><?= icon('save') ?>Save status</button>
      </form>
    </section>

    <section class="card">
      <header class="card__head card__head--bordered"><h2 class="card__title">Notes</h2></header>
      <form class="card__pad" method="post" action="<?= e(admin_url('leads/' . $l['id'] . '/note')) ?>">
        <?= csrf_field() ?>
        <label class="sr-only" for="lead-note">New note</label>
        <textarea class="input" id="lead-note" name="note" rows="3" maxlength="2000" placeholder="e.g. Sent shortlist of 3 universities, waiting for transcripts" required></textarea>
        <button class="btn btn--secondary btn--block" type="submit" style="margin-top:10px"><?= icon('plus') ?>Add note</button>
      </form>
      <?php if ($notes): ?>
        <ol class="lead-notes">
          <?php foreach ($notes as $n): ?><li><p><?= nl2br(e($n['note'])) ?></p><small><?= e($n['admin_name'] ?: 'Admin') ?> · <?= e(date('j M Y, H:i', strtotime($n['created_at']))) ?></small></li><?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </aside>
</div>
