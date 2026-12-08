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
<section class="review">
    <div class="container review__c">
		<?if($arParams['BLOCK_TITLE']):?>
        <div class="review-title">
            <?=$arParams['~BLOCK_TITLE'];?>
        </div>
		<?endif;?>
    </div>
    <div class="review__content">
        <div class="reviews__list">
			<?foreach($arResult['ITEMS'] AS $index => $arItem):?>
			<?
			$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
			$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => "Будет удалена вся информация, связанная с этой записью. Продолжить?"));
			$client = $arResult['CLIENTS'][$arItem['PROPERTIES']['CLIENT']['VALUE']];
			?>
            <div class="reviews__item" data-id="<?=$arItem['ID'];?>" data-slide="<?=$index + 1;?>">
                <div class="reviews__item-img">
                    <img title="<?=$client['NAME'];?>" src="<?=$client['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$client['PREVIEW_PICTURE']['ALT'];?>">
                </div>
            </div>
            <?endforeach;?>
        </div>
        <div class="reviews-slider">
			<?foreach($arResult['ITEMS'] AS $index => $arItem):
			$client = $arResult['CLIENTS'][$arItem['PROPERTIES']['CLIENT']['VALUE']];
			?>
			<div class="reviews-slider-item" data-id="<?=$arItem['ID'];?>">
                    <img title="<?=$client['NAME'];?>" src="<?=$client['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$client['PREVIEW_PICTURE']['ALT'];?>" class="reviews-slider-item__logo">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/review/p1.png" alt="" class="reviews-slider-item-photo">
                    <div class="reviews-slider-item-name"><?=$arItem['PROPERTIES']['AUTHOR']['VALUE'];?></div>
                    <div class="reviews-slider-item-post"><?=$arItem['PROPERTIES']['POST']['VALUE'];?></div>
                    <div class="reviews-slider-item-text"><?=$arItem['PREVIEW_TEXT'];?></div>
			</div>
			<?endforeach;?>
        </div>
        <button class="reviews-slider__arrow reviews-slider__arrow--prev" type="button" aria-label="Предыдущий отзыв">
            <svg width="9" height="16" viewBox="0 0 9 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M8.13211 8L7.69369 7.4955L1.15915 0L0 1.00901L6.09614 8L0 14.991L1.15915 16L7.69369 8.50451L8.13211 8Z" fill="#D9D9D9" />
            </svg>
        </button>
        <button class="reviews-slider__arrow reviews-slider__arrow--next" type="button" aria-label="Следующий отзыв">
            <svg width="9" height="16" viewBox="0 0 9 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M8.13211 8L7.69369 7.4955L1.15915 0L0 1.00901L6.09614 8L0 14.991L1.15915 16L7.69369 8.50451L8.13211 8Z" fill="#D9D9D9" />
            </svg>
        </button>
    </div>
</section>
