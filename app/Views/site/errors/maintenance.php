<?php
$this->layout('site/errors/layout', ['pageTitle' => 'Back soon · Abroadigo Education']);
$wa = wa_link((string) setting('whatsapp.msg_generic', "Hi Abroadigo, I'd like free guidance about studying in Malaysia."));
?>
<span class="e-code">Back soon</span>
<h1>We are making a few improvements.</h1>
<p><?= e((string) setting('maintenance.message', 'We will be back shortly. For anything urgent, message us on WhatsApp.')) ?></p>
<div class="e-actions"><a class="btn btn-primary" href="<?= e($wa) ?>" rel="noopener">Message us on WhatsApp</a></div>
