<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?if (!empty($arResult)):?>
	<?
	foreach($arResult as $arItem):
		if($arParams["MAX_LEVEL"] == 1 && $arItem["DEPTH_LEVEL"] > 1) 
			continue;
	?>
	<a title="<?=$arItem["TEXT"]?>" href="<?=$arItem["LINK"]?>" class="footer-link<?if($arItem["SELECTED"]):?> footer-link__selected<?endif;?>">
		<?=$arItem["TEXT"]?>
	</a>
	<?endforeach?>
<?endif?>
