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
<section class="work">
    <div class="container work__c">
        <div class="work-text">
            <div class="work-text-title"><?=$arItem['PREVIEW_TEXT'];?></div>
            <div class="work-text-desc"><?=$arItem['DETAIL_TEXT'];?></div>
        </div>
        <div class="work__items">
			<?if($arProps['BLOCKS']['VALUE']):?>
			<?foreach($arProps['BLOCKS']['VALUE'] AS $arBlock):?>
            <div class="work__item">
				<?if($arBlock['SUB_VALUES']['BLOCK_ICON']['~VALUE']):?>
                <img src="<?=\CFile::GetPath($arBlock['SUB_VALUES']['BLOCK_ICON']['~VALUE']);?>" alt="<?=$arBlock['SUB_VALUES']['BLOCK_NAME']['~VALUE'];?>" class="work__item-icon">
				<?endif;?>
                <div class="work__item-info">
                    <div class="work__item-title"><?=$arBlock['SUB_VALUES']['BLOCK_NAME']['~VALUE'];?></div>
                    <?if($arBlock['SUB_VALUES']['BLOCK_TEXT']['~VALUE']):?>
					<div class="work__item-desc"><?=$arBlock['SUB_VALUES']['BLOCK_TEXT']['~VALUE'];?></div>
					<?endif;?>
                </div>
            </div>
            <?endforeach;?>
			<?endif;?>
            <div class="work__item --order">
                <div class="work__item-info">
                <div class="work__item-title">Оставьте заявку 
                    на&nbsp;расчет стоимости</div>
                <div class="work__item-desc">Мы познакомимся поближе <br>
                    с&nbsp;вами и&nbsp;вашим проектом и&nbsp;дадим предварительную оценку </div>
            </div>
            <a href="#project_form" class="btn work__item-btn">
                <span>
                    Оставить заявку
                </span>
            </a>
        </div>
    </div>
</section>