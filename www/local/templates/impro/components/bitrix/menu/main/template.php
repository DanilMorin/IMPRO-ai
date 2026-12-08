<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?if (!empty($arResult)):?>
<div class="header-menu-wrap">
	<div class="header-menu">
		<div class="header-menu-head">
			Главная
		</div>
		<div class="header-menu-list">
			<?
			foreach($arResult as $arItem):
				if($arParams["MAX_LEVEL"] == 1 && $arItem["DEPTH_LEVEL"] > 1) 
					continue;
			?>
				<div class="header-menu-item<?if($arItem["SELECTED"]):?> header-menu-item__selected<?endif;?>">
					<a title="<?=$arItem["TEXT"]?>" href="<?=$arItem["LINK"]?>" class="header-menu-link">
						<?=$arItem["TEXT"]?>
					</a>
				</div>
			<?endforeach?>
		</div>
	</div>
</div>
<?endif?>
