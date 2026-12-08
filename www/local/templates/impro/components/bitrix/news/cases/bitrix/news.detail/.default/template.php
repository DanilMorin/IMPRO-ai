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

$casePropertyCodes = [
	'CASE_SECOND_TITLE',
	'CASE_CLIENT_TEXT',
	'CASE_GOAL',
	'CASE_RESULT',
	'CASE_PROJECT_FEATURES',
	'CASE_RELEASE',
	'CASE_BOOKING_TITILE',
	'CASE_BOOKING_DESC',
	'CASE_BOOKING_ON',
];

/**
 * Возвращает подготовленное Bitrix значение свойства.
 * DISPLAY_VALUE сохраняет форматирование свойств типа HTML/текст.
 */
$getCasePropertyValue = static function (string $code) use ($arResult): string {
	$value = $arResult['DISPLAY_PROPERTIES'][$code]['DISPLAY_VALUE'] ?? '';

	if (is_array($value)) {
		$value = implode('<br>', array_filter($value, static fn($item) => $item !== ''));
	}

	return (string)$value;
};

$casePhotos = [];
$photoIds = $arResult['PROPERTIES']['CASE_PHOTOS']['VALUE'] ?? [];
$photoIds = is_array($photoIds) ? $photoIds : [$photoIds];

foreach (array_filter($photoIds) as $photoId) {
	$file = CFile::GetFileArray($photoId);
	if (is_array($file)) {
		$casePhotos[] = $file;
	}
}

$casePhotoGroups = [
	'first' => array_slice($casePhotos, 0, 2),
	'second' => array_slice($casePhotos, 2, 2),
	'third' => array_slice($casePhotos, 4),
];

$projectMetaItems = [];
$projectMetaProperties = [
	'AREAS',
	'SUBJECTS',
	'ACHIEVEMENTS',
];

foreach ($projectMetaProperties as $propertyCode) {
	$property = $arResult['PROPERTIES'][$propertyCode] ?? [];
	$linkedIblockId = (int)($property['LINK_IBLOCK_ID'] ?? 0);
	$linkedElementIds = array_values(array_filter(array_map(
		'strval',
		(array)($property['VALUE'] ?? [])
	)));

	if (!$linkedIblockId || !$linkedElementIds) {
		continue;
	}

	$linkedItems = [];
	$linkedElements = CIBlockElement::GetList(
		[],
		[
			'IBLOCK_ID' => $linkedIblockId,
			'ID' => $linkedElementIds,
			'ACTIVE' => 'Y',
		],
		false,
		false,
		['ID', 'NAME', 'PROPERTY_ICON']
	);

	while ($linkedElement = $linkedElements->Fetch()) {
		$linkedItems[(string)$linkedElement['ID']] = [
			'NAME' => $linkedElement['NAME'],
			'ICON' => !empty($linkedElement['PROPERTY_ICON_VALUE'])
				? CFile::GetPath($linkedElement['PROPERTY_ICON_VALUE'])
				: '',
		];
	}

	foreach ($linkedElementIds as $linkedElementId) {
		if (isset($linkedItems[$linkedElementId])) {
			$projectMetaItems[] = $linkedItems[$linkedElementId];
		}
	}
}

$showBookingHero = ($arResult['PROPERTIES']['CASE_BOOKING_ON']['VALUE_XML_ID'] ?? '') === 'YES';

// Своя вёрстка выводится как есть, без экранирования
$customHtml = $arResult['PROPERTIES']['CASE_CUSTOM_HTML']['~VALUE'] ?? '';
$customHtml = trim((string)(is_array($customHtml) ? ($customHtml['TEXT'] ?? '') : $customHtml));
$showStandardContent = $customHtml === ''
	|| ($arResult['PROPERTIES']['CASE_CUSTOM_HTML_ONLY']['VALUE_XML_ID'] ?? '') !== 'YES';
?>

<section class="hero small-hero">
    <div class="hero__c container hero__c--subpage">
        <div class="hero__main hero__main--subpage">
            <ul class="breadcrumbs">
				<li><a href="/">Главная</a></li>
				<li><a href="/cases/">Кейсы</a></li>
				<li><span><?=htmlspecialcharsbx($arResult['NAME'])?></span></li>
            </ul>
        </div>
    </div>
</section>
<section class="project">
    <header class="project__header">
        <div class="project__title">
            <h1 class="t-title">
				<?=htmlspecialcharsbx($arResult['NAME'])?>
            </h1>
			<?php if ($projectMetaItems): ?>
            <ul class="project__card">
				<?php foreach ($projectMetaItems as $projectMetaItem): ?>
                <li class="project__card-item">
					<?php if ($projectMetaItem['ICON']): ?>
						<img
							src="<?=htmlspecialcharsbx($projectMetaItem['ICON'])?>"
							alt="<?=htmlspecialcharsbx($projectMetaItem['NAME'])?>"
						/>
					<?php endif; ?>
					<p class="t-caption"><?=htmlspecialcharsbx($projectMetaItem['NAME'])?></p>
                </li>
				<?php endforeach; ?>
            </ul>
			<?php endif; ?>
        </div>
    </header>
    <?php if ($showStandardContent): ?>
    <div class="project__image">
		<?if($arParams["DISPLAY_PICTURE"]!="N" && is_array($arResult["DETAIL_PICTURE"])):?>
		<img
			class="project__img"
			src="<?=$arResult["DETAIL_PICTURE"]["SRC"]?>"
			alt="<?=$arResult["DETAIL_PICTURE"]["ALT"]?>"
			title="<?=$arResult["DETAIL_PICTURE"]["TITLE"]?>"
			/>
	<?endif?>
    </div>

    <div class="about-project">
        <div class="about-project__button"><a class="t-caption" href="">Описание проекта</a></div>
        <div class="about-project__card">
            <div class="about-project__title">
                <h2 class="t-title-section">
                    <?=$getCasePropertyValue('CASE_SECOND_TITLE')?>
                </h2>
            </div>
            <div class="about-project__nav">
                <div class="about-project__client">
                    <h2 class="t-text-muted">Клиент</h2>
                    <div class="t-text"><?=$getCasePropertyValue('CASE_CLIENT_TEXT')?></div>
                </div>
                <div class="about-project__goal">
                    <h2 class="t-text-muted">Цель проекта</h2>
                    <div class="t-text"><?=$getCasePropertyValue('CASE_GOAL')?></div>
                </div>
            </div>
        </div>
        <!--код для мобилки, так как переставить некоторые элементы невозможно-->
        <div class="about-project__card-mobile">
            <div class="about-project__title">
                <h2 class="t-title-section">
                    <?=$getCasePropertyValue('CASE_SECOND_TITLE')?>
                </h2>
            </div>
            <div class="about-project__button"><a class="t-caption" href="">Описание проекта</a></div>
            <div class="about-project__nav">
                <div class="about-project__client">
                    <h2 class="t-text-muted">Клиент</h2>
                    <div class="t-text"><?=$getCasePropertyValue('CASE_CLIENT_TEXT')?></div>
                </div>
                <div class="about-project__goal">
                    <h2 class="t-text-muted">Цель проекта</h2>
                    <div class="t-text"><?=$getCasePropertyValue('CASE_GOAL')?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="about-module">
        <article class="about-module__card">
            <a class="about-module__button t-caption" href="">О задаче</a>
            <div class="about-module__description">
               	<?if($arResult["DETAIL_TEXT"] <> ''):?>
					<?echo $arResult["DETAIL_TEXT"];?>
				<?endif?>
            </div>
        </article>
        <?php if ($casePhotoGroups['first']): ?>
            <div class="about-module__images">
                <?php foreach ($casePhotoGroups['first'] as $photo): ?>
                    <img
                        src="<?=htmlspecialcharsbx($photo['SRC'])?>"
                        alt="<?=htmlspecialcharsbx($arResult['NAME'])?>"
                        loading="lazy"
                    />
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <article class="about-module__card">
            <a class="about-module__button t-caption" href="">Особенности проекта</a>
            <div class="about-module__description">
                <?=$getCasePropertyValue('CASE_PROJECT_FEATURES')?>
            </div>
        </article>
        <article class="about-module__card">
            <a class="about-module__button t-caption" href="">Публикация работы</a>
            <div class="about-module__description">
                <?=$getCasePropertyValue('CASE_RELEASE')?>
            </div>
        </article>
       <?php if ($casePhotoGroups['second']): ?>
            <div class="about-module__images">
                <?php foreach ($casePhotoGroups['second'] as $photo): ?>
                    <img
                        src="<?=htmlspecialcharsbx($photo['SRC'])?>"
                        alt="<?=htmlspecialcharsbx($arResult['NAME'])?>"
                        loading="lazy"
                    />
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <article class="about-module__card">
            <a class="about-module__button t-caption" href="">Результаты</a>
            <div class="about-module__description">
                <?=$getCasePropertyValue('CASE_RESULT')?>
            </div>
        </article>

        <?php if ($casePhotoGroups['third']): ?>
            <div class="about-module__images" style="flex-wrap: wrap;">
                <?php foreach ($casePhotoGroups['third'] as $photo): ?>
                    <img
                        src="<?=htmlspecialcharsbx($photo['SRC'])?>"
                        alt="<?=htmlspecialcharsbx($arResult['NAME'])?>"
                        loading="lazy" style="flex: 1; width: calc(50% - 1px);"
                    />
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>
<?php if ($customHtml !== ''): ?>
<?php // Анимация появления блоков, как в исходной вёрстке кейсов: data-case-page + case-reveal. ?>
<link rel="stylesheet" href="<?=CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/assets/css/case-reveal.css')?>">
<section class="case-custom" data-case-page>
    <?=$customHtml?>
</section>
<script src="<?=CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/assets/js/case-reveal.js')?>" defer></script>
<?php endif; ?>
<?php if ($showBookingHero): ?>
<section class="booking-hero">
    <div class="booking-hero__glow booking-hero__glow--left"></div>
    <div class="booking-hero__glow booking-hero__glow--center"></div>
    <div class="booking-hero__glow booking-hero__glow--bottom"></div>

    <div class="booking-hero__container">
        <div class="booking-hero__content">
            <h2 class="booking-hero__title t-title-section-small">
                <?=$getCasePropertyValue('CASE_BOOKING_TITILE')?>
            </h2>

            <div class="booking-hero__text t-text">
                <?=$getCasePropertyValue('CASE_BOOKING_DESC')?>
            </div>

            <a href="#" class="booking-hero__button t-caption">Оставить заявку
                <svg width="13" height="15" viewBox="0 0 13 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M2.92322 5.63466C3.51361 5.92168 4.11858 6.193 4.73813 6.44638C5.53747 6.77152 5.52532 7.81644 4.72355 8.13933C4.11615 8.38599 3.5209 8.64834 2.9378 8.92638C2.03156 9.35691 1.30512 10.0543 0.901804 10.9176C0.530076 11.7113 0.240954 12.541 0.0295799 13.355C-0.201231 14.2429 0.972262 14.8618 1.68899 14.2339C4.47816 11.7921 7.77026 9.65738 11.5386 8.1326C12.3403 7.80747 12.3403 6.76928 11.5386 6.44414C7.78241 4.91937 4.56563 2.68602 1.71329 0.248622C0.998987 -0.36353 -0.152639 0.241895 0.0660242 1.11864C0.277399 1.97072 0.561661 2.82504 0.935818 3.64573C1.32455 4.5023 2.03399 5.19966 2.92322 5.63466Z"
                        fill="white" />
                </svg>
            </a>
        </div>

        <div class="booking-hero__visual">
            <div class="booking-hero__all">
                <div class="booking-hero__widget--settings">
                    <img src="/local/templates/impro/assets/img/cases/settings.svg" alt="" />
                </div>

                <div class="booking-hero__widget--docs">
                    <img src="/local/templates/impro/assets/img/cases/docs.svg" alt="" />
                </div>

                <div class="booking-hero__chart-circle">
                    <img src="/local/templates/impro/assets/img/cases/chart-circle.svg" alt="Круг для визуального акцента" />
                </div>
                <!--круг для визуального акцента, не несет функциональной нагрузки-->
                <div class="booking-hero__chart-lines">
                    <img src="/local/templates/impro/assets/img/cases/chart-lines.svg" alt="Линии для визуального акцента" />
                </div>
                <!-- линии для визуального акцента, не несут функциональной нагрузки -->

                <div class="booking-hero__phone">
                    <img src="/local/templates/impro/assets/img/cases/phone.png" alt="Экран бронирования" />
                </div>

                <div class="booking-hero__tablet">
                    <img src="/local/templates/impro/assets/img/cases/tablet.png" alt="Графики" />
                </div>

                <div class="booking-hero__widget--stats">
                    <img src="/local/templates/impro/assets/img/cases/stats.svg" alt="" />
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
