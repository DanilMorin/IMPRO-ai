<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);

if(!$arResult['ITEMS'])return;
?>
<section class="features">
    <div class="features__list">
		<?foreach($arResult['ITEMS'] AS $index => $arItem):?>
		<?
		$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
		$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => "Будет удалена вся информация, связанная с этой записью. Продолжить?"));
		?>
        <div class="features__item">
			<?if($arItem['PROPERTIES']['ICON']['VALUE']):?>
            <div class="features__item-icon icon">
				<div class="icon-inner"><img src="<?=\CFile::GetPath($arItem['PROPERTIES']['ICON']['VALUE']);?>" alt="<?=$arItem['NAME'];?>"></div>
			</div>
			<?endif;?>
            <div class="features__item-name"><?=$arItem['PREVIEW_TEXT'];?></div>
        </div>
        <?endforeach;?>
    </div>
</section>
<style>
	.features .features__list .features__item:last-child{
		border-right: none;
	}
</style>