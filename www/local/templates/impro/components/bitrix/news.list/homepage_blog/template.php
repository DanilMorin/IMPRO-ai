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
<section class="blog">
    <div class="container blog__c">
		<?if($arParams['BLOCK_TITLE']):?>
        <div class="blog__title">
            <?=$arParams['~BLOCK_TITLE'];?>
        </div>
		<?endif;?>
        <div class="blog__list">
		<?foreach($arResult['ITEMS'] AS $arItem):?>
			<?
			$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
			$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => "Будет удалена вся информация, связанная с этой записью. Продолжить?"));
			?>
			<div data-id="<?=$arItem['ID'];?>" class="blog-card-wrapper">
				<a href="<?=$arItem['DETAIL_PAGE_URL'];?>" class="blog-card">
					<span class="blog-card-preview">
						<img src="<?=$arItem['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$arItem['PREVIEW_PICTURE']['ALT'];?>">
					</span>
					<span class="blog-card-date"><?=$arItem['DISPLAY_ACTIVE_FROM'];?></span>
					<span class="blog-card-title"><?=$arItem['NAME'];?></span>
				</a>
			</div>
        <?endforeach;?>
        </div>
        <a href="<?=$arResult['LIST_PAGE_URL'];?>" class="btn blog__btn">
            <span>
                Читать блог
            </span>
        </a>
    </div>
 </section>