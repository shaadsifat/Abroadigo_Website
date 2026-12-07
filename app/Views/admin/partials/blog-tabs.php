<?php
/** Sub-navigation for the blog screens (posts, categories, authors, tags). Var: $on */
$tabs = ['post' => ['Posts', 'blog/posts', 'newspaper'], 'post_category' => ['Categories', 'blog/categories', 'tag'], 'author' => ['Authors', 'blog/authors', 'user'], 'tag' => ['Tags', 'blog/tags', 'tag']];
?>
<nav class="subnav" aria-label="Blog">
  <?php foreach ($tabs as $k => [$label, $path, $ic]): ?>
    <a class="subnav__a<?= $on === $k ? ' is-on' : '' ?>" href="<?= e(admin_url($path)) ?>"<?= $on === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
