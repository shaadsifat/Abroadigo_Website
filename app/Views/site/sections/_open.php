<?php
/** Opening tag for a public section: background + optional #anchor. Vars: $bg, $anchor, $extra */
$cls = 'section' . ($bg === 'soft' ? ' section--soft' : ($bg === 'navy' ? ' section--navy' : '')) . (!empty($extra) ? ' ' . $extra : '');
?>
<section class="<?= e($cls) ?>"<?= $anchor !== '' ? ' id="' . e($anchor) . '"' : '' ?>>
