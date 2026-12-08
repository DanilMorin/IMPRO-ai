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
$arProps = $arItem['PROPERTIES'];

$social = [
	'LINK_TG' => '/local/templates/impro/assets/img/telegram.svg',
	'LINK_WA' => '/local/templates/impro/assets/img/whatsapp.svg',
];
?>
<div class="header-right">
	<?foreach($social AS $PROP_CODE => $ICON):
	if(!isset($arProps[$PROP_CODE])) continue;
	if(!$arProps[$PROP_CODE]['VALUE']) continue;
	?>
	<a href="<?=$arProps[$PROP_CODE]['VALUE'];?>" class="header-link" target="_blank">
		<img src="<?=$ICON;?>" alt="<?=$arProps[$PROP_CODE]['NAME'];?>">
	</a>
	<?endforeach;?>
	<a href="#project_form" class="btn header-btn">
		<span>Обсудить проект</span>
	</a>
</div>