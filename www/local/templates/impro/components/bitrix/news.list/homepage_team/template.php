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

$delay = 0.1;
$teamItems = array_values($arResult['ITEMS']);
$layoutSlots = array(0, 1, 2, false, 3, false, false, 4, 5, false, false);
$extraItemIndex = 6;
?>

<section class="team">
    <div class="container team__c">
        <?if($arParams['BLOCK_TITLE']):?>
        <div class="team-title">
            <?=$arParams['~BLOCK_TITLE'];?>
        </div>
        <?endif;?>
    </div>
    <div class="team__list">
        <?foreach($layoutSlots AS $slot):?>
            <?
            $arItem = null;

            if($slot !== false && isset($teamItems[$slot])){
                $arItem = $teamItems[$slot];
            }elseif($slot === false && isset($teamItems[$extraItemIndex])){
                $arItem = $teamItems[$extraItemIndex];
                $extraItemIndex++;
            }
            ?>
            <?if($arItem):?>
                <?
                $this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
                $this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => "Будет удалена вся информация, связанная с этой записью. Продолжить?"));
                ?>
        <div class="team__item" data-id="<?=$arItem['ID'];?>">
            <div title="<?=$arItem['NAME'];?>" class="team__item-img wow fadeInBlur" data-wow-duration="0.3s" data-wow-delay="<?=$delay;?>s">
                <img src="<?=$arItem['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$arItem['PREVIEW_PICTURE']['ALT'];?>">
            </div>
        </div>
            <?else:?>
        <div class="team__item"></div>
            <?endif;?>
            <?
            $delay += 0.3;
            ?>
        <?endforeach;?>
        <?while(isset($teamItems[$extraItemIndex])):?>
            <?
            $arItem = $teamItems[$extraItemIndex];
            $this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
            $this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => "Будет удалена вся информация, связанная с этой записью. Продолжить?"));
            ?>
        <div class="team__item" data-id="<?=$arItem['ID'];?>">
            <div title="<?=$arItem['NAME'];?>" class="team__item-img wow fadeInBlur" data-wow-duration="0.3s" data-wow-delay="<?=$delay;?>s">
                <img src="<?=$arItem['PREVIEW_PICTURE']['SRC'];?>" alt="<?=$arItem['PREVIEW_PICTURE']['ALT'];?>">
            </div>
        </div>
            <?
            $delay += 0.3;
            $extraItemIndex++;
            ?>
        <?endwhile;?>
        <div class="team__item --order" data-event="jqm" data-name="resume" data-param-id="19" data-popup="#popup-team">
            <div class="team__item-info wow fadeInBlur" data-wow-duration="0.3s" data-wow-delay="<?=$delay;?>s">
                <div class="team__item-info-plus">+1</div>
                <div class="team__item-info-text">
                    Мы растем и ищем профессионалов для&nbsp;амбициозных проектов
                </div>
            </div>
        </div>
    </div>
</section>
