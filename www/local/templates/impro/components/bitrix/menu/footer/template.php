<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?if (!empty($arResult)):?>
<div class="footer-menu-list">
	<?
	foreach($arResult as $arItem):
		if($arParams["MAX_LEVEL"] == 1 && $arItem["DEPTH_LEVEL"] > 1) 
			continue;
	?>
	<a title="<?=$arItem["TEXT"]?>" href="<?=$arItem["LINK"]?>" class="footer-menu-item<?if($arItem["SELECTED"]):?> footer-menu-item__selected<?endif;?>">
		<span><?=$arItem["TEXT"]?></span>
	</a>
	<?endforeach?>
</div>
<?endif?>
