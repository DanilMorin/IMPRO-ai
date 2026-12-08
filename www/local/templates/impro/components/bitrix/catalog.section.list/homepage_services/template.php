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
?>
<div class="services__list">
	<?foreach($arResult['SECTIONS'] as &$arSection):?>
	<div class="services__item wow fadeInUp" data-id="<?=$arSection['ID'];?>">
		<div class="container services__item__c">            
			<div class="services__item-name">
			<?=$arSection['NAME'];?>
			</div>
			<div class="services__item-info">
				<div class="services__item-text">
					<?=$arSection['DESCRIPTION'];?>
				</div>
				<?if($arSection['ICONS']):?>
				<div class="services__item-methods">
					<?foreach($arSection['ICONS'] AS $arIcon):?>
					<div class="services__item-method icon --min"><div class="icon-inner"><img src="<?=$arIcon['SRC'];?>" alt="<?=$arIcon['ALT'];?>"></div></div>
					<?endforeach;?>
				</div>
				<?endif;?>
				<?if($arResult['ITEMS'] && isset($arResult['ITEMS'][$arSection['ID']]) && $arResult['ITEMS'][$arSection['ID']]):?>
				<div class="services__item-tags">
					<?foreach($arResult['ITEMS'][$arSection['ID']] AS $arItem):?>
					<a data-id="<?=$arItem['ID'];?>" href="<?=$arItem['DETAIL_PAGE_URL'];?>" class="services__item-tag"><?=$arItem['NAME'];?></a>
					<?endforeach;?>
				</div>
				<?endif;?>
				<?if($arResult['BENEFITS'] && $arSection['UF_BENEFITS']):?>
				<div class="services__item-features<?if(count($arSection['UF_BENEFITS']) > 2):?> --flex<?endif;?>">
					<?foreach($arSection['UF_BENEFITS'] AS $benefit_id):
					$arBenefit = $arResult['BENEFITS'][$benefit_id] ?? null;
					if(!$arBenefit) continue;
					?>
					<div class="services__item-features-item">
						<?if($arBenefit['ICON']):?>
						<img src="<?=$arBenefit['ICON']['SRC'];?>" alt="<?=$arBenefit['ICON']['ALT'];?>" class="services__item-features-icon">
						<?endif;?>					
						<div class="services__item-features-text">
							<?=$arBenefit['NAME'];?>
						</div>
					</div>
					<?endforeach;?>
				</div>
				<?endif;?>
			</div>
			<?if($arDirection = $arResult['DIRECTIONS'][$arSection['UF_DIRECTION']]):?>
			<div class="services__item-order">
				<div class="services__item-price">
					<div class="services__item-price-title">Стоимость</div>
					<div class="services__item-price-val">от <?=formatCurrency($arDirection['PROPERTY_PRICE_VALUE']);?></div>
				</div>
				<a href="#project_form" class="services__item-price-btn btn">
					<span>
						Оставить заявку
					</span>
				</a>
			</div>
			<?endif;?>
		</div>
	</div>
	<?endforeach;?>
</div>