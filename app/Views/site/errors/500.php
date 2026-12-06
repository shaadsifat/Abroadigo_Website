<?php
$this->layout('site/errors/layout', ['pageTitle' => 'Something went wrong · Abroadigo Education']);
$title = 'Something went wrong on our side.';
$text = 'Please try again in a minute. If it keeps happening, message us on WhatsApp and we will help right away.';
try {
    $title = (string) setting('ui_strings.error_title', $title);
    $text = (string) setting('ui_strings.error_text', $text);
} catch (\Throwable) {
}
?>
<span class="e-code">Error 500</span>
<h1><?= e($title) ?></h1>
<p><?= e($text) ?></p>
<div class="e-actions">
  <a class="btn btn-primary" href="/">Try the home page</a>
</div>
