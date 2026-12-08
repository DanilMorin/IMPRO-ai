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

if(!$arResult['SECTIONS'])return;

$lottieBySectionCode = array_column($arResult['SECTIONS'], 'UF_LOTTIE', 'CODE');
$lottieSourceSections = ['bots' => 'web', 'support' => 'design'];
?>
<div class="service_list">
    <div class="service_list-item-wrap">
		<?foreach($arResult['SECTIONS'] as $arSection):?>
        <?php
        $sectionCode = $arSection['CODE'] ?? '';
        $lottieSourceCode = $lottieSourceSections[$sectionCode] ?? '';
        $lottieUrl = (string)($lottieBySectionCode[$lottieSourceCode] ?? $arSection['UF_LOTTIE'] ?? '');
        ?>
        <div class="service_list-item container" data-id="<?=$arSection['ID'];?>">
			<?if($lottieUrl !== ''):?>
			<dotlottie-wc
                src="<?=htmlspecialcharsbx($lottieUrl, ENT_QUOTES, false);?>"
                style="width: 300px;height: 300px"
                speed="1"
                autoplay
                loop
            >
            </dotlottie-wc>
			<?endif;?>
            <div class="service_list-item-info">
				<h2 class="service_list-item-title">
                    <?=$arSection['NAME'];?>
                </h2>
				<div class="service_list-item-desc">
                    <?=$arSection['DESCRIPTION'];?>
                </div>
				<?if($arResult['ITEMS'] && isset($arResult['ITEMS'][$arSection['ID']]) && $arResult['ITEMS'][$arSection['ID']]):?>
				<div class="service_list-item-list">
				<?foreach($arResult['ITEMS'][$arSection['ID']] AS $arItem):?>
				<a data-id="<?=$arItem['ID'];?>" href="<?=$arItem['DETAIL_PAGE_URL'];?>" class="service_list-item-list-item">
					<div class="service_list-item-list-name">
						<?=$arItem['NAME'];?>
					</div>
					<div class="service_list-item-list-price">
						от <?=formatCurrency($arItem['PROPERTY_MIN_PRICE_VALUE']);?>  
					</div>
					<div class="service_list-item-list-go">

					</div>
				</a>
				<?endforeach;?>
				</div>
				<?endif;?>
			</div>
		</div>
		<?endforeach;?>
	</div>
</div>
