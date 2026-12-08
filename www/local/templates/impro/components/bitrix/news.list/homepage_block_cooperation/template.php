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
<section class="long">
    <div class="container long__c">
        <div class="long__title">
            <?=$arItem['PREVIEW_TEXT'] ?: $arItem['NAME'];?>
        </div>
		<?if($arItem['DETAIL_TEXT']):?>
        <div class="long__text">
            <?=$arItem['DETAIL_TEXT'];?>
        </div>
		<?endif;?>
		<?if($arProps['COUNTER']['VALUE']):?>
        <div class="long__circle">
            <div class="long__circle__count">
                <?=$arProps['COUNTER']['VALUE'];?>
            </div>
            <div class="long__circle__text">
                <?=$arProps['COUNTER']['DESCRIPTION'];?>
            </div>
        </div>
		<?endif;?>
    </div>
	<?if($arProps['HISTORY']['VALUE']):?>
    <div class="long__timeline">
        <div class="long__timeline__c container">
			<?foreach($arProps['HISTORY']['VALUE'] AS $value):?>
			<div class="long__timeline-item"><?=$value;?></div>
			<?endforeach;?>
		</div>
    </div>
	<?endif;?>
 </section>