<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @var CBitrixComponentTemplate $this */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);

$templatePath = SITE_TEMPLATE_PATH;
$selectedCaseSubjects = $_GET['case_subjects'] ?? [];

if(!is_array($selectedCaseSubjects)){
	$selectedCaseSubjects = [$selectedCaseSubjects];
}

$selectedCaseSubjects = array_values(array_unique(array_filter(array_map(function($subject){
	$subject = trim((string)$subject);
	return preg_match('/^[a-z0-9_-]+$/i', $subject) ? $subject : '';
}, $selectedCaseSubjects))));

$buildCaseFilterUrl = function(array $subjects) use ($APPLICATION){
	$subjects = array_values(array_unique(array_filter($subjects)));
	$url = $APPLICATION->GetCurPage(false);

	if(!$subjects){
		return $url;
	}

	return $url.'?'.http_build_query(['case_subjects' => $subjects]);
};
?>

<?if(!empty($arResult['AREAS']) || !empty($arResult['SUBJECTS'])):?>
	<section class="nav-blog nav-blog--big">
	<div class="nav-blog__wrap container" data-blog-filter-nav>
			<div class="nav-blog__wrapper">
				<a class="nav-blog__item<?=!$selectedCaseSubjects ? ' active' : '';?>" href="<?=htmlspecialcharsbx($buildCaseFilterUrl([]));?>" data-filter="all" aria-pressed="<?=!$selectedCaseSubjects ? 'true' : 'false';?>">Все</a>
				<?foreach($arResult['AREAS'] as $item):?>
					<?
					$isSelected = in_array($item['CODE'], $selectedCaseSubjects, true);
					$nextSelectedSubjects = $isSelected
						? array_values(array_diff($selectedCaseSubjects, [$item['CODE']]))
						: array_merge($selectedCaseSubjects, [$item['CODE']]);
					?>
					<a
						class="nav-blog__item<?=$isSelected ? ' active' : '';?>"
						href="<?=htmlspecialcharsbx($buildCaseFilterUrl($nextSelectedSubjects));?>"
						data-filter="<?=htmlspecialcharsbx($item['CODE']);?>"
						aria-pressed="<?=$isSelected ? 'true' : 'false';?>"
					>
						<?=htmlspecialcharsbx($item['NAME']);?>
					</a>
				<?endforeach;?>
			</div>
			<?if(!empty($arResult['SUBJECTS'])):?>
				<div class="nav-blog__wrapper">
					<?foreach($arResult['SUBJECTS'] as $item):?>
						<?
						$isSelected = in_array($item['CODE'], $selectedCaseSubjects, true);
						$nextSelectedSubjects = $isSelected
							? array_values(array_diff($selectedCaseSubjects, [$item['CODE']]))
							: array_merge($selectedCaseSubjects, [$item['CODE']]);
						?>
						<a
							class="nav-blog__item<?=$isSelected ? ' active' : '';?>"
							href="<?=htmlspecialcharsbx($buildCaseFilterUrl($nextSelectedSubjects));?>"
							data-filter="<?=htmlspecialcharsbx($item['CODE']);?>"
							aria-pressed="<?=$isSelected ? 'true' : 'false';?>"
						>
							<?=htmlspecialcharsbx($item['NAME']);?>
						</a>
					<?endforeach;?>
				</div>
			<?endif;?>
	</div>
</section>
<?endif;?>

<section class="cases">
	<?if($arParams["DISPLAY_TOP_PAGER"]):?>
		<div class="container"><?=$arResult["NAV_STRING"]?></div>
	<?endif;?>

	<div class="cases-list" data-blog-list>
		<?foreach($arResult['ITEMS'] as $arItem):?>
			<?
			$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
			$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), ["CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')]);

			$areaIds = (array)($arItem['PROPERTIES']['AREAS']['VALUE'] ?? []);
			$subjectIds = (array)($arItem['PROPERTIES']['SUBJECTS']['VALUE'] ?? []);
			$achievementIds = (array)($arItem['PROPERTIES']['ACHIEVEMENTS']['VALUE'] ?? []);
			$filterList = [];

			foreach($areaIds as $areaId)
			{
				if(isset($arResult['AREAS'][$areaId]))
				{
					$filterList[] = $arResult['AREAS'][$areaId]['CODE'];
				}
			}
			foreach($subjectIds as $subjectId)
			{
				if(isset($arResult['SUBJECTS'][$subjectId]))
				{
					$filterList[] = $arResult['SUBJECTS'][$subjectId]['CODE'];
				}
			}

			?>
			<div class="cases-item cases-item--linked" id="<?=$this->GetEditAreaId($arItem['ID']);?>" data-filter-list="<?=htmlspecialcharsbx(implode(' ', $filterList));?>">
				<?if(is_array($arItem['PREVIEW_PICTURE'])):?>
					<img src="<?=$arItem['PREVIEW_PICTURE']['SRC'];?>" alt="<?=htmlspecialcharsbx($arItem['PREVIEW_PICTURE']['ALT'] ?: $arItem['NAME']);?>" class="cases-item__bg">
				<?endif;?>

				<div class="cases-item__content">
					<a href="<?=htmlspecialcharsbx($arItem['DETAIL_PAGE_URL']);?>" class="cases-item__card-link" aria-label="<?=htmlspecialcharsbx($arItem['NAME']);?>"></a>
					<div class="cases-item__top">
						<?if(!empty($areaIds)):?>
							<div class="cases-item__tags">
								<?foreach($areaIds as $areaId):?>
									<?if(!isset($arResult['AREAS'][$areaId])) continue;?>
									<a href="<?=htmlspecialcharsbx($buildCaseFilterUrl([$arResult['AREAS'][$areaId]['CODE']]));?>" class="cases-item__tag">
										<?=htmlspecialcharsbx($arResult['AREAS'][$areaId]['NAME']);?>
									</a>
								<?endforeach;?>
							</div>
						<?endif;?>

						<div class="cases-item__nav">
							<?foreach($achievementIds as $achievementId):?>
								<?if(empty($arResult['ACHIEVEMENTS'][$achievementId]['ICON'])) continue;?>
								<div class="cases-item__label">
									<img src="<?=$arResult['ACHIEVEMENTS'][$achievementId]['ICON'];?>" alt="<?=htmlspecialcharsbx($arResult['ACHIEVEMENTS'][$achievementId]['NAME']);?>">
								</div>
							<?endforeach;?>
							<a href="<?=$arItem['DETAIL_PAGE_URL'];?>" title="Подробнее" class="cases-item__link">
								<img src="<?=$templatePath;?>/assets/img/cases/link.svg" alt="Подробнее">
							</a>
						</div>
					</div>

					<div class="cases-item__bottom">
						<?if(!empty($subjectIds)):?>
							<div class="cases-item__category-wrap">
								<?foreach($subjectIds as $subjectId):?>
									<?if(!isset($arResult['SUBJECTS'][$subjectId])) continue;?>
									<?
									$subjectCode = $arResult['SUBJECTS'][$subjectId]['CODE'];
									?>
									<a href="<?=htmlspecialcharsbx($buildCaseFilterUrl([$subjectCode]));?>" class="cases-item__category" data-filter="<?=htmlspecialcharsbx($subjectCode);?>">
										<?=htmlspecialcharsbx($arResult['SUBJECTS'][$subjectId]['NAME']);?>
									</a>
								<?endforeach;?>
							</div>
						<?endif;?>

						<a href="<?=$arItem['DETAIL_PAGE_URL'];?>" class="cases-item__name">
							<?=htmlspecialcharsbx($arItem['NAME']);?>
						</a>
						<?if($arItem['PREVIEW_TEXT']):?>
							<div class="cases-item__desc">
								<?=$arItem['PREVIEW_TEXT'];?>
							</div>
						<?endif;?>
					</div>
				</div>
			</div>
		<?endforeach;?>

		<div class="cases-item cases-item-action">
			<img src="<?=$templatePath;?>/assets/img/cases/10.png" alt="" class="cases-item__bg">
			<div class="cases-item__content">
				<div class="cases-item__t">
					<div class="cases-item__count">+1</div>
					<div class="cases-item__project">Здесь может быть<br>ваш проект</div>
				</div>
				<div class="cases-item__b">
					<a href="#project_form" class="btn cases-item__btn">
						<span>Обсудить проект</span>
					</a>
				</div>
			</div>
		</div>
	</div>

	<?if($arParams["DISPLAY_BOTTOM_PAGER"]):?>
		<div class="container"><?=$arResult["NAV_STRING"]?></div>
	<?endif;?>
</section>
