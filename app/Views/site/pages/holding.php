<?php
$this->layout('site/errors/layout', ['pageTitle' => 'Abroadigo Education — Study in Malaysia from Bangladesh']);
$wa = wa_link((string) setting('whatsapp.msg_generic', "Hi Abroadigo, I'd like free guidance about studying in Malaysia."));
?>
<span class="e-code">Bangladesh → Malaysia</span>
<h1><?= e((string) setting('general.tagline', 'Your next chapter starts here.')) ?></h1>
<p><?= e((string) setting('general.subline', '')) ?></p>
<div class="e-actions">
  <a class="btn btn-primary" href="<?= e($wa) ?>" rel="noopener">Chat on WhatsApp</a>
</div>
<p style="margin-top:28px;font-size:14px;color:#94A3B8">Our new website is being built. [Phase 1 holding page]</p>
