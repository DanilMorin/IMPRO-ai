<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="blog-article__author">
    <?php if (!empty($authorPhoto['SRC'])): ?>
    <img src="<?=htmlspecialcharsbx($authorPhoto['SRC'])?>" alt="<?=htmlspecialcharsbx($authorName)?>" width="48" height="48" loading="lazy">
    <?php endif; ?>
    <div>
        <p class="blog-article__author-name"><?=htmlspecialcharsbx($authorName)?></p>
        <?php if ($authorRole !== ''): ?>
        <p class="blog-article__author-role"><?=htmlspecialcharsbx($authorRole)?></p>
        <?php endif; ?>
    </div>
</div>
