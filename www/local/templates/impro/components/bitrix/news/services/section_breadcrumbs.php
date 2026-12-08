<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$breadcrumbs = array_values((array)($GLOBALS['serviceBreadcrumbSections'] ?? []));
?>
<ul class="breadcrumbs">
    <li><a href="/">Главная</a></li>
    <li><a href="/services/">Услуги</a></li>
    <?php foreach ($breadcrumbs as $index => $breadcrumb): ?>
        <?php if ($index === count($breadcrumbs) - 1): ?>
            <li><span><?=htmlspecialcharsbx($breadcrumb['TITLE']);?></span></li>
        <?php else: ?>
            <li><a href="<?=htmlspecialcharsbx($breadcrumb['LINK']);?>"><?=htmlspecialcharsbx($breadcrumb['TITLE']);?></a></li>
        <?php endif; ?>
    <?php endforeach; ?>
</ul>
