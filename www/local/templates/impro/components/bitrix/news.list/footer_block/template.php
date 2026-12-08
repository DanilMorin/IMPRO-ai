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

$arItem = $arResult['ITEMS'][0];
?>
<div class="footer-text">
	<?if($arItem['PREVIEW_TEXT_TYPE'] === 'text'):?><p><?endif;?>
	<?=$arItem['PREVIEW_TEXT'];?>
	<?if($arItem['PREVIEW_TEXT_TYPE'] === 'text'):?></p><?endif;?>
</div>
<div class="footer-person">
	<?if($arItem['PREVIEW_PICTURE']):?>
	<img src="<?=$arItem['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$arItem['PREVIEW_PICTURE']['ALT'];?>" class="footer-person-img">
	<?endif;?>
	<div class="footer-person-info">
		<div class="footer-person-name">
			<?=$arItem['PROPERTIES']['NAME']['VALUE'];?>
		</div>
		<div class="footer-person-post">
			<?=$arItem['DETAIL_TEXT'];?>
		</div>
	</div>  
</div>