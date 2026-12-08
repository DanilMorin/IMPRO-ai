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
?>
<section class="telegram">
    <div class="container telegram__c">
		<?if($arProps['SOCIALS']['VALUE']):?>
        <div class="telegram-icons">
			<?foreach($arProps['SOCIALS']['VALUE'] AS $arBlock):?>
            <a target="_blank" title="<?=$arBlock['SUB_VALUES']['SOCIAL_TITLE']['VALUE'];?>" href="<?=$arBlock['SUB_VALUES']['SOCIAL_LINK']['VALUE'];?>" class="telegram-icon">
				<?if($arBlock['SUB_VALUES']['SOCIAL_ICON']['~VALUE']):?>
                <img src="<?=\CFile::GetPath($arBlock['SUB_VALUES']['SOCIAL_ICON']['~VALUE']);?>" alt="<?=$arBlock['SUB_VALUES']['SOCIAL_TITLE']['VALUE'];?>" />
				<?else:?>
				<?=$arBlock['SUB_VALUES']['SOCIAL_TITLE']['VALUE'];?>
				<?endif;?>
            </a>
            <?endforeach;?>
        </div>
		<?endif;?>
        <div class="telegram__title">
            <?=$arItem['PREVIEW_TEXT'] ?: $arItem['NAME'];?>
        </div>
        <div class="telegram__text">
            <?=$arItem['DETAIL_TEXT'];?>
        </div>
		<?if($arProps['LINK']['VALUE']):?>
        <a href="<?=$arProps['LINK']['VALUE'];?>" class="btn telegram__btn">
            <span>
                <?=$arProps['LINK']['DESCRIPTION'] ?: 'Подписаться';?>
            </span>
        </a>
		<?endif;?>
    </div>
	<?if($arItem['PREVIEW_PICTURE'] || $arItem['DETAIL_PICTURE']):?>
    <div class="telegram__dec">
		<?if($arItem['PREVIEW_PICTURE']):?>
        <img src="<?=$arItem['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$arItem['PREVIEW_PICTURE']['ALT'];?>" class="telegram__img --p1 wow fadeInRight" data-wow-duration="0.3s" data-wow-delay="0.1s">
		<?endif;?>
		<?if($arItem['DETAIL_PICTURE']):?>
        <img src="<?=$arItem['DETAIL_PICTURE']['SRC'];?>" alt="<?=$arItem['DETAIL_PICTURE']['ALT'];?>" class="telegram__img --p2 wow fadeInLeft" data-wow-duration="0.3s" data-wow-delay="0.4s">
		<?endif;?>
    </div>
	<?endif;?>
</section>