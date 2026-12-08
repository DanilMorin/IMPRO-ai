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
<section class="digital">
    <div class="container digital__c">
        <div class="digital__lottie">
            <lottie-player
                id="lottie-scroll-1"
                src="https://lottie.host/55042155-408c-41bd-9846-105fbaffcbf7/SV6Nl358FI.json"
                style="width: 100%; height: 100%; opacity: 0.8"
            ></lottie-player>
        </div>
        <div class="digital__wrap">
            <div class="digital__text">
                <?=$arItem['PREVIEW_TEXT'];?>
            </div>
            <div class="digital__sub">
                <?=$arItem['DETAIL_TEXT'];?>
            </div>
        </div>
        <?if($arProps['BUTTON']['VALUE']):?>
        <a href="<?=$arProps['BUTTON']['DESCRIPTION'] ?: '#';?>" class="digital__btn btn">
            <span>
                <?=$arProps['BUTTON']['VALUE'];?>
            </span>
        </a>
        <?endif;?>
    </div>
</section>