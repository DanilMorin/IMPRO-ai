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
	'LINK_VK' => '/local/templates/impro/assets/img/icon/social/vk.svg',
	'LINK_TG' => '/local/templates/impro/assets/img/icon/social/tg.svg',
	'LINK_BE' => '/local/templates/impro/assets/img/icon/social/be.svg',
	'LINK_WA' => '/local/templates/impro/assets/img/icon/social/wa.svg',
	'LINK_DF' => '/local/templates/impro/assets/img/icon/social/4.svg',
	'LINK_YT' => '/local/templates/impro/assets/img/icon/social/yt.svg',
];
?>
<div class="footer-contacts" data-id="<?=$arItem['ID'];?>">
	<div class="footer-contacts-title">
		<?=$arParams['~BLOCK_TITLE'];?>
	</div>
	<div class="footer-contacts-content">
		<?if($arProps['EMAIL']['VALUE']):?>
		<a href="mailto:<?=$arProps['EMAIL']['VALUE'];?>" class="footer-contacts-email"><?=$arProps['EMAIL']['VALUE'];?></a>
		<?endif;?>
		<div class="footer-contacts-social-list">
			<?foreach($social AS $PROP_CODE => $ICON):
			if(!isset($arProps[$PROP_CODE])) continue;
			if(!$arProps[$PROP_CODE]['VALUE']) continue;
			?>
			<a target="_blank" href="<?=$arProps[$PROP_CODE]['VALUE'];?>" class="footer-contacts-social-item icon">
				<span class="icon-inner">
					<img src="<?=$ICON;?>" alt="<?=$arProps[$PROP_CODE]['NAME'];?>">
				</span>
			</a>
			<?endforeach;?>
		</div>
	</div>

</div>