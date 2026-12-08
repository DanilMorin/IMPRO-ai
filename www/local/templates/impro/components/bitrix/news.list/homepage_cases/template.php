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
<section class="cases">
    <div class="cases-list">
		<?foreach($arResult['ITEMS'] AS $index => $arItem):?>
		<?
		$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
		$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => "Будет удалена вся информация, связанная с этой записью. Продолжить?"));
		?>
        <div class="cases-item cases-item--linked" data-id="<?=$arItem['ID'];?>">
            <img src="<?=$arItem['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$arItem['PREVIEW_PICTURE']['ALT'];?>" class="cases-item__bg">
            <div class="cases-item__content">
                <a href="<?=htmlspecialcharsbx($arItem['DETAIL_PAGE_URL']);?>" class="cases-item__card-link" aria-label="<?=htmlspecialcharsbx($arItem['NAME']);?>"></a>
                <div class="cases-item__top">
					<?if($arItem['PROPERTIES']['AREAS']['VALUE']):?>
					<div class="cases-item__tags">
						<?foreach($arItem['PROPERTIES']['AREAS']['VALUE'] AS $areId):
						if(!isset($arResult['AREAS'][$areId])) continue;
						?>
                        <a href="/cases/?case_subjects%5B0%5D=<?=rawurlencode($arResult['AREAS'][$areId]['CODE']);?>" class="cases-item__tag"><?=$arResult['AREAS'][$areId]['NAME'];?></a>
                        <?endforeach;?>
                     </div>
					 <?endif;?>
                     <div class="cases-item__nav">
						 <?if($arItem['PROPERTIES']['ACHIEVEMENTS']['VALUE']):?>
						 <?foreach($arItem['PROPERTIES']['ACHIEVEMENTS']['VALUE'] AS $achId):
						 if(!isset($arResult['ACHIEVEMENTS'][$achId])) continue;
						 ?>
                         <div class="cases-item__label"><img src="<?=$arResult['ACHIEVEMENTS'][$achId]['ICON'];?>" alt="<?=$arResult['ACHIEVEMENTS'][$achId]['NAME'];?>"></div>
						 <?endforeach;?>
						 <?endif;?>
                         <a href="<?=$arItem['DETAIL_PAGE_URL'];?>" title="Подробнее" class="cases-item__link">
                             <img src="/local/templates/impro/assets/img/cases/link.svg" alt="Подробнее">
                         </a>
                     </div>
                </div>
                
                <div class="cases-item__bottom">
					<?if($arItem['PROPERTIES']['SUBJECTS']['VALUE']):?>
					<div class="cases-item__category-wrap">
					 <?foreach($arItem['PROPERTIES']['SUBJECTS']['VALUE'] AS $subjectId):
					 if(!isset($arResult['SUBJECTS'][$subjectId])) continue;
					 ?>
                    <a href="/cases/?case_subjects%5B0%5D=<?=rawurlencode($arResult['SUBJECTS'][$subjectId]['CODE']);?>" class="cases-item__category">
                        <?=$arResult['SUBJECTS'][$subjectId]['NAME'];?>
                    </a>
					<?endforeach;?>
					</div>
					<?endif;?>
                    <a href="<?=$arItem['DETAIL_PAGE_URL'];?>" class="cases-item__name">
                        <?=$arItem['NAME'];?>
                    </a>
                    <div class="cases-item__desc">
                        <?=$arItem['PREVIEW_TEXT'];?>
                    </div>
                </div>
            </div>
        </div>
		<?endforeach;?>
        <div class="cases-item">
            <img src="/local/templates/impro/assets/img/cases/10.png" alt="" class="cases-item__bg">
            <div class="cases-item__content">
                <div class="cases-item__t">
                    <div class="cases-item__count">
                        <?=$arResult['TOTAL'];?>+
                    </div>
                    <div class="cases-item__project">
                        Других проектов
                    </div>
                </div>
                <div class="cases-item__b">
                    <div class="cases-item__b__photo">
                        <img src="/local/templates/impro/assets/img/cases/m1.png" alt="">
                        <img src="/local/templates/impro/assets/img/cases/m2.png" alt="">
                        <img src="/local/templates/impro/assets/img/cases/m3.png" alt="">
                        <img src="/local/templates/impro/assets/img/cases/m4.png" alt="">
                        <img src="/local/templates/impro/assets/img/cases/m5.png" alt="">
                    </div>
                    <a href="<?=$arResult['LIST_PAGE_URL'];?>" class="btn cases-item__btn">
                        <span>
                            Смотреть все
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
