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
<div class="hero__tags tags">
	<?foreach($arResult['ITEMS'] AS $index => $arItem):?>
	<?
	$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
	$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => "Будет удалена вся информация, связанная с этой записью. Продолжить?"));
	$client = $arResult['CLIENTS'][$arItem['PROPERTIES']['CLIENT']['VALUE']];
	?>
	<a href="<?=$arItem['PROPERTIES']['LINK']['VALUE'];?>" title="<?=$arItem['NAME'];?>" class="tag-item">
		<div class="tag-item-inner">
			<img src="<?=\CFile::GetPath($arItem['PROPERTIES']['ICON']['VALUE']);?>" alt="<?=$arItem['NAME'];?>" class="tag-item-icon">
			<span class="tag-item-text"><?=$arItem['NAME'];?></span>
		</div>
	</a>
	<?endforeach;?>
</div>