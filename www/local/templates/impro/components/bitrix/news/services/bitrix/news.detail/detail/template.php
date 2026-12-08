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

$minTime = trim((string)($arResult['PROPERTIES']['MIN_TIME']['VALUE'] ?? ''));
$dopTextTitleValue = $arResult['PROPERTIES']['DOP_TEXT_TITLE']['~VALUE']
    ?? $arResult['PROPERTIES']['DOP_TEXT_TITLE']['VALUE']
    ?? '';
$dopTextTitleType = 'TEXT';

if (is_array($dopTextTitleValue)) {
    $dopTextTitleType = strtoupper((string)($dopTextTitleValue['TYPE'] ?? 'TEXT'));
    $dopTextTitle = trim((string)($dopTextTitleValue['TEXT'] ?? ''));
} else {
    $dopTextTitle = trim((string)$dopTextTitleValue);
}

$prepareHtmlProperty = static function ($property) {
    $value = $property['~VALUE'] ?? $property['VALUE'] ?? '';

    if (is_array($value)) {
        return [
            'TEXT' => trim((string)($value['TEXT'] ?? '')),
            'TYPE' => strtoupper((string)($value['TYPE'] ?? 'TEXT')),
        ];
    }

    return [
        'TEXT' => trim((string)$value),
        'TYPE' => 'TEXT',
    ];
};

$digitalMain = $prepareHtmlProperty($arResult['PROPERTIES']['DIGITAL_MAIN_TEXT'] ?? []);
$digitalDop = $prepareHtmlProperty($arResult['PROPERTIES']['DIGITAL_DOP_TEXT'] ?? []);
$howTitle = $prepareHtmlProperty($arResult['PROPERTIES']['HOW_TITLE'] ?? []);
$mocapTitle = $prepareHtmlProperty($arResult['PROPERTIES']['MOCAP_TITLE'] ?? []);
$mocapTitleText = $mocapTitle['TYPE'] === 'HTML'
    ? html_entity_decode(strip_tags($mocapTitle['TEXT']), ENT_QUOTES | ENT_HTML5, 'UTF-8')
    : $mocapTitle['TEXT'];
$hasMocapTitle = (bool)preg_match('/[^\s\p{Z}\x{200B}\x{FEFF}]/u', $mocapTitleText);
$serviceMaketContent = $prepareHtmlProperty($arResult['PROPERTIES']['SERVICE_MAKET_CONTENT'] ?? []);
$serviceMaketActiveProperty = $arResult['PROPERTIES']['SERVICE_MAKET_ACTIVE'] ?? [];
$serviceMaketActive = ($serviceMaketActiveProperty['VALUE_XML_ID'] ?? '') === 'Y'
    || (
        ($serviceMaketActiveProperty['VALUE_XML_ID'] ?? '') === ''
        && trim((string)($serviceMaketActiveProperty['VALUE'] ?? '')) !== ''
    );
$mocapImageIds = array_values(array_filter(array_map(
    'intval',
    (array)($arResult['PROPERTIES']['MOCAP_IMAGES']['VALUE'] ?? [])
)));
$mocapImages = [];

foreach ($mocapImageIds as $mocapImageId) {
    $mocapImage = CFile::GetFileArray($mocapImageId);

    if (is_array($mocapImage) && !empty($mocapImage['SRC'])) {
        $mocapImages[] = $mocapImage;
    }
}

$heroConfigFallback = [
    'classes' => ['hero', 'hero--dop'],
    'attributes' => [],
    'image' => '/assets/img/zag_2.png',
    'image_classes' => ['hero__zag', 'hero__zag-2'],
    'glow' => false,
    'features_position' => 'inside-main',
    'breadcrumbs_nav' => false,
];
$heroConfigFile = __DIR__ . '/include/service/hero-config.php';
$heroConfigs = null;

if (is_file($heroConfigFile) && is_readable($heroConfigFile)) {
    try {
        $loadedHeroConfigs = require $heroConfigFile;
        if (is_array($loadedHeroConfigs)) {
            $heroConfigs = $loadedHeroConfigs;
        }
    } catch (\Throwable $exception) {
        $heroConfigs = null;
    }
}

$isValidHeroClasses = static function ($classes) {
    if (!is_array($classes) || $classes === []) {
        return false;
    }

    foreach ($classes as $className) {
        if (!is_string($className) || !preg_match('/^[a-zA-Z0-9_-]+$/', $className)) {
            return false;
        }
    }

    return true;
};
$isValidHeroConfig = static function ($config) use ($isValidHeroClasses) {
    if (!is_array($config)) {
        return false;
    }

    foreach (['classes', 'image_classes', 'attributes', 'image', 'glow', 'features_position', 'breadcrumbs_nav'] as $key) {
        if (!array_key_exists($key, $config)) {
            return false;
        }
    }

    if (!$isValidHeroClasses($config['classes']) || !$isValidHeroClasses($config['image_classes'])) {
        return false;
    }
    if (!is_array($config['attributes']) || !is_string($config['image']) || strpos($config['image'], '/assets/img/') !== 0 || strpos($config['image'], '..') !== false) {
        return false;
    }
    if (!is_bool($config['glow']) || !is_bool($config['breadcrumbs_nav']) || !in_array($config['features_position'], ['inside-main', 'outside-main'], true)) {
        return false;
    }

    foreach ($config['attributes'] as $attributeName => $attributeValue) {
        if (!is_string($attributeName) || !preg_match('/^(data|aria)-[a-zA-Z0-9_-]+$/', $attributeName) || !is_scalar($attributeValue)) {
            return false;
        }
    }

    return true;
};

$heroConfig = $heroConfigFallback;
$heroConfigIsLoaded = false;
if (is_array($heroConfigs) && isset($heroConfigs['default'])) {
    $configuredDefault = array_replace($heroConfigFallback, is_array($heroConfigs['default']) ? $heroConfigs['default'] : []);
    if ($isValidHeroConfig($configuredDefault)) {
        $heroConfig = $configuredDefault;
        $heroConfigIsLoaded = true;
    }
}

$heroSectionIds = [];
$currentHeroSectionId = (int)($arResult['IBLOCK_SECTION_ID'] ?? 0);
if ($currentHeroSectionId > 0) {
    $heroSectionIds[] = $currentHeroSectionId;
}
$heroIblockId = (int)($arResult['IBLOCK_ID'] ?? $arParams['IBLOCK_ID'] ?? 0);
if ($heroIblockId > 0 && (int)($arResult['ID'] ?? 0) > 0 && class_exists('CIBlockElement') && method_exists('CIBlockElement', 'GetElementGroups')) {
    $heroElementGroups = CIBlockElement::GetElementGroups((int)$arResult['ID'], true, ['ID']);
    if (is_object($heroElementGroups)) {
        while ($heroElementGroup = $heroElementGroups->Fetch()) {
            $heroSectionId = (int)($heroElementGroup['ID'] ?? 0);
            if ($heroSectionId > 0 && !in_array($heroSectionId, $heroSectionIds, true)) {
                $heroSectionIds[] = $heroSectionId;
            }
        }
    }
}

$heroVariant = 'default';
if ($heroConfigIsLoaded && is_array($heroConfigs) && $heroIblockId > 0 && class_exists('CIBlockSection') && method_exists('CIBlockSection', 'GetNavChain')) {
    foreach ($heroSectionIds as $heroSectionId) {
        $heroSectionChain = CIBlockSection::GetNavChain($heroIblockId, $heroSectionId, ['ID', 'CODE']);
        if (!is_object($heroSectionChain)) {
            continue;
        }

        while ($heroSection = $heroSectionChain->Fetch()) {
            $sectionCode = strtolower(trim((string)($heroSection['CODE'] ?? '')));
            if ($sectionCode !== '' && $sectionCode !== 'default' && isset($heroConfigs[$sectionCode]) && is_array($heroConfigs[$sectionCode])) {
                $heroVariant = $sectionCode;
                break 2;
            }
        }
    }
}

if ($heroVariant !== 'default' && isset($heroConfigs[$heroVariant]) && is_array($heroConfigs[$heroVariant])) {
    $variantConfig = $heroConfigs[$heroVariant];
    if (($variantConfig['extends'] ?? null) === 'default') {
        unset($variantConfig['extends']);
        $variantConfig = array_replace($heroConfig, $variantConfig);
    }

    if ($isValidHeroConfig($variantConfig)) {
        $heroConfig = $variantConfig;
    } else {
        $heroVariant = 'default';
    }
}

$digitalDefaultConfig = [
    'classes' => ['digital', 'digital--inner'],
    'images' => [
        '1' => '/assets/img/t1.png',
        '2' => '/assets/img/t2.png',
        '3' => '/assets/img/t3.png',
        '4' => '/assets/img/t4.png',
    ],
];
$digitalConfigFile = __DIR__ . '/include/service/digital-config.php';
$digitalConfigs = null;

if (is_file($digitalConfigFile) && is_readable($digitalConfigFile)) {
    try {
        $loadedDigitalConfigs = require $digitalConfigFile;
        if (is_array($loadedDigitalConfigs)) {
            $digitalConfigs = $loadedDigitalConfigs;
        }
    } catch (\Throwable $exception) {
        $digitalConfigs = null;
    }
}

$isValidDigitalConfig = static function ($config) {
    if (!is_array($config) || !isset($config['classes'], $config['images']) || !is_array($config['classes']) || !is_array($config['images']) || $config['classes'] === []) {
        return false;
    }

    foreach ($config['classes'] as $className) {
        if (!is_string($className) || !preg_match('/^[a-zA-Z0-9_-]+$/', $className)) {
            return false;
        }
    }

    foreach (['1', '2', '3', '4'] as $imageIndex) {
        if (!array_key_exists($imageIndex, $config['images'])) {
            return false;
        }

        $imagePath = $config['images'][$imageIndex];
        if ($imageIndex === '1' && ($imagePath === null || $imagePath === '')) {
            continue;
        }
        if (!is_string($imagePath) || strpos($imagePath, '/assets/img/') !== 0 || strpos($imagePath, '..') !== false || !preg_match('/^\/assets\/img\/[a-zA-Z0-9_ .\/-]+$/', $imagePath)) {
            return false;
        }
    }

    return true;
};

$digitalConfig = $digitalDefaultConfig;
$digitalBaseConfig = $digitalDefaultConfig;
$digitalConfigIsLoaded = false;
if (is_array($digitalConfigs) && isset($digitalConfigs['default']) && is_array($digitalConfigs['default'])) {
    $configuredDigitalDefault = array_replace_recursive($digitalDefaultConfig, $digitalConfigs['default']);
    if ($isValidDigitalConfig($configuredDigitalDefault)) {
        $digitalBaseConfig = $configuredDigitalDefault;
        $digitalConfig = $digitalBaseConfig;
        $digitalConfigIsLoaded = true;
    }
}

if ($digitalConfigIsLoaded && $heroVariant !== 'default' && isset($digitalConfigs[$heroVariant]) && is_array($digitalConfigs[$heroVariant])) {
    $configuredDigitalVariant = array_replace_recursive($digitalBaseConfig, $digitalConfigs[$heroVariant]);
    if ($isValidDigitalConfig($configuredDigitalVariant)) {
        $digitalConfig = $configuredDigitalVariant;
    }
}

$digitalClassAttribute = htmlspecialcharsbx(implode(' ', $digitalConfig['classes']));
$digitalImageSrc = static function ($imagePath) {
    return htmlspecialcharsbx(SITE_TEMPLATE_PATH . $imagePath);
};

$heroSectionAttributes = '';
foreach ($heroConfig['attributes'] as $heroAttributeName => $heroAttributeValue) {
    $heroSectionAttributes .= ' ' . htmlspecialcharsbx($heroAttributeName) . '="' . htmlspecialcharsbx((string)$heroAttributeValue) . '"';
}
$heroClassAttribute = htmlspecialcharsbx(implode(' ', $heroConfig['classes']));
$heroImageClassAttribute = htmlspecialcharsbx(implode(' ', $heroConfig['image_classes']));
$heroImageUrl = htmlspecialcharsbx(SITE_TEMPLATE_PATH . $heroConfig['image']);

$renderHeroFeatures = static function ($achievements) {
    ?>
    <div class="hero__features --flex">
        <?if(!empty($achievements)):?>
            <?foreach($achievements as $achievement):?>
            <div class="hero__features-item">
                <?if(!empty($achievement['ICON'])):?>
                <img src="<?=htmlspecialcharsbx($achievement['ICON']);?>" alt="" class="hero__features-icon" />
                <?endif;?>
                <div class="hero__features-text">
                    <div class="hero__features-name"><?=htmlspecialcharsbx(($achievement['TITLE'] ?? '') !== '' ? $achievement['TITLE'] : ($achievement['NAME'] ?? ''));?></div>
                    <?if(!empty($achievement['DESCRIPTION'])):?>
                    <div class="hero__features-desc"><?=htmlspecialcharsbx($achievement['DESCRIPTION']);?></div>
                    <?endif;?>
                </div>
            </div>
            <?endforeach;?>
        <?endif;?>
    </div>
    <?php
};
?>

<link rel="stylesheet" href="<?=CUtil::GetAdditionalFileURL($templateFolder . '/style.css');?>" />

<section class="<?=$heroClassAttribute;?>" id="hero-block"<?=$heroSectionAttributes;?>>
    <?if($heroConfig['glow']):?>
    <div class="booking-hero__glow booking-hero__glow--bottom"></div>
    <?endif;?>
    <div class="hero__c container hero__c--subpage">
        <div class="hero__main hero__main--subpage">
            <?php
            $heroBreadcrumbs = [
                ['TITLE' => 'Главная', 'LINK' => '/'],
                ['TITLE' => 'Услуги', 'LINK' => '/services/'],
            ];
            foreach (($GLOBALS['serviceBreadcrumbSections'] ?? []) as $sectionBreadcrumb) {
                $heroBreadcrumbs[] = $sectionBreadcrumb;
            }
            $heroBreadcrumbs[] = ['TITLE' => $arResult['NAME'], 'LINK' => ''];
            ?>
            <?if($heroConfig['breadcrumbs_nav']):?><nav aria-label="breadcrumbs"><?endif;?>
            <ul class="breadcrumbs" itemscope itemtype="http://schema.org/BreadcrumbList">
                <?foreach($heroBreadcrumbs as $breadcrumbIndex => $breadcrumb):?>
                <?if($breadcrumb['LINK'] !== ''):?>
                <li class="bx-breadcrumb-item" itemprop="itemListElement" itemscope itemtype="http://schema.org/ListItem">
                    <a href="<?=htmlspecialcharsbx($breadcrumb['LINK']);?>" itemprop="item"><span itemprop="name"><?=htmlspecialcharsbx($breadcrumb['TITLE']);?></span></a>
                    <meta itemprop="position" content="<?=$breadcrumbIndex + 1;?>" />
                </li>
                <?else:?>
                <li class="bx-breadcrumb-item"><span><?=htmlspecialcharsbx($breadcrumb['TITLE']);?></span></li>
                <?endif;?>
                <?endforeach;?>
            </ul>
            <?if($heroConfig['breadcrumbs_nav']):?></nav><?endif;?>

            <div class="hero__tags tags hero__tags--subpage">
                <div class="glass-button tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/coin.svg" alt="" class="tag-item-icon" />
                        <span class="tag-item-text">от <?=formatCurrency($arResult['PROPERTIES']['MIN_PRICE']['VALUE']);?></span>
                    </div>
                </div>
                <?if($minTime !== ''):?>
                <div class="glass-button tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/time.svg" alt="" class="tag-item-icon" />
                        <span class="tag-item-text"><?=htmlspecialcharsbx($minTime);?></span>
                    </div>
                </div>
                <?endif;?>
            </div>
            <div class="hero__h1__wrap">
                <h1 class="hero__h1 animate-custom-7 wow"><?=htmlspecialcharsbx($arResult['NAME']);?></h1>
            </div>
            <?if($heroConfig['features_position'] === 'inside-main'):$renderHeroFeatures($arResult['HERO_ACHIEVEMENTS'] ?? []);endif;?>
        </div>
        <div class="hero__txt">
            <?if($dopTextTitle !== ''):?>
            <p><?if($dopTextTitleType === 'HTML'):?><?=$dopTextTitle;?><?else:?><?=nl2br(htmlspecialcharsbx($dopTextTitle));?><?endif;?></p>
            <?endif;?>
            <a href="#form" class="btn"><span>Обсудить проект</span></a>
        </div>
        <?if($heroConfig['features_position'] === 'outside-main'):$renderHeroFeatures($arResult['HERO_ACHIEVEMENTS'] ?? []);endif;?>
        <?$APPLICATION->IncludeComponent(
            "bitrix:news.list",
            "homepage_clients",
            [
                "IBLOCK_TYPE" => "content",
                "IBLOCK_ID" => "3",
                "NEWS_COUNT" => "999",
                "SORT_BY1" => "ACTIVE_FROM",
                "SORT_ORDER1" => "DESC",
                "SORT_BY2" => "SORT",
                "SORT_ORDER2" => "ASC",
                "FIELD_CODE" => ["ID", "NAME"],
                "PROPERTY_CODE" => ["LOGO_ICON"],
                "CHECK_DATES" => "Y",
                "CACHE_TYPE" => "A",
                "CACHE_TIME" => "36000000",
                "CACHE_GROUPS" => "Y",
                "SET_TITLE" => "N",
                "INCLUDE_IBLOCK_INTO_CHAIN" => "N",
                "ADD_SECTIONS_CHAIN" => "N",
                "DISPLAY_TOP_PAGER" => "N",
                "DISPLAY_BOTTOM_PAGER" => "N",
            ],
            false
        );?>
    </div>
    <img src="<?=$heroImageUrl;?>" alt="" class="<?=$heroImageClassAttribute;?>" />
</section>

<!-- HERO BLOCK END -->

<!-- dev BLOCK START -->
<?if($hasMocapTitle || $mocapImages):?>
<section class="dev" id="block-2">
    <div class="dev__c" id="pinned">
        <?if($hasMocapTitle):?>
        <div class="dev-head container">
            <div class="dev-text animate-custom-7 wow">
                <?if($mocapTitle['TYPE'] === 'HTML'):?><?=$mocapTitle['TEXT'];?><?else:?><?=nl2br(htmlspecialcharsbx($mocapTitle['TEXT']));?><?endif;?>
            </div>

            <?$APPLICATION->IncludeFile(
                SITE_DIR . "include/service_dev_icons.php",
                [],
                [
                    "MODE" => "php",
                    "NAME" => "Иконки блока мокапов",
                    "TEMPLATE" => "include_area.php",
                ]
            );?>
        </div>
        <?endif;?>

        <?if($mocapImages):?>
        <div class="dev-sticky-start" aria-hidden="true"></div>
        <!-- Специальный контейнер для залипания -->
        <div class="dev-sticky-container">
            <div class="dev-content-wrapper">
                <div class="dec">
                    <div class="dec-1"></div>
                    <div class="dec-2"></div>
                </div>
                <div class="dev-content container" id="animated">
                    <?foreach($mocapImages as $mocapImage):?>
                    <div class="dev-content-item">
                        <img src="<?=htmlspecialcharsbx($mocapImage['SRC']);?>" alt="" />
                    </div>
                    <?endforeach;?>
                </div>
            </div>
        </div>
        <!-- Spacer обеспечивает вертикальную дистанцию для sticky-анимации -->
        <div class="dev-scroll-spacer" aria-hidden="true"></div>
        <?endif;?>
    </div>
</section>
<?endif;?>
<?if($mocapImages):?>
<script src="<?=CUtil::GetAdditionalFileURL($templateFolder . '/script.js');?>"></script>
<?endif;?>

<!-- dev BLOCK END -->


<?php
$normalizeMultipleProperty = static function (array $property): array {
    $values = $property['~VALUE'] ?? $property['VALUE'] ?? [];

    if ($values === '' || $values === null) {
        return [];
    }

    return is_array($values) ? array_values($values) : [$values];
};

$priceServiceTitles = $normalizeMultipleProperty($arResult['PROPERTIES']['PRICE_SERVICE_TITLE'] ?? []);
$priceServiceDescriptions = $normalizeMultipleProperty($arResult['PROPERTIES']['PRICE_SERVICE_DESC'] ?? []);
$priceServiceCostValues = $normalizeMultipleProperty($arResult['PROPERTIES']['PRICE_SERVICE_COST_VALUE'] ?? []);
$priceServiceCardsCount = max(
    count($priceServiceTitles),
    count($priceServiceDescriptions),
    count($priceServiceCostValues)
);
$priceServiceCards = [];

for ($index = 0; $index < $priceServiceCardsCount; $index++) {
    $card = [
        'TITLE' => trim((string)($priceServiceTitles[$index] ?? '')),
        'DESCRIPTION' => trim((string)($priceServiceDescriptions[$index] ?? '')),
        'COST_VALUE' => trim((string)($priceServiceCostValues[$index] ?? '')),
    ];

    if (implode('', $card) !== '') {
        $priceServiceCards[] = $card;
    }
}
?>

<?php if ($priceServiceCards): ?>
<section class="dev-vars">
    <?php foreach ($priceServiceCards as $card): ?>
    <div class="dev-vars-item">
        <div class="dev-vars-item-top">
            <?php if ($card['TITLE'] !== ''): ?>
            <div class="dev-vars-item-title"><?=htmlspecialcharsbx($card['TITLE']);?></div>
            <?php endif; ?>

            <?php if ($card['DESCRIPTION'] !== ''): ?>
            <div class="dev-vars-item-desc"><?=nl2br(htmlspecialcharsbx($card['DESCRIPTION']));?></div>
            <?php endif; ?>
        </div>

        <?php if ($card['COST_VALUE'] !== ''): ?>
        <div class="dev-vars-item-cost">
            <div class="dev-vars-item-cost-title">Стоимость</div>
            <div class="dev-vars-item-cost-val"><?=htmlspecialcharsbx($card['COST_VALUE']);?></div>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>



<!-- DIGITAL BLOCK START -->

<?if($digitalMain['TEXT'] !== ''):?>
<section class="<?=$digitalClassAttribute;?>">
    <?if($digitalConfig['images']['1'] !== null && $digitalConfig['images']['1'] !== ''):?>
    <img src="<?=$digitalImageSrc($digitalConfig['images']['1']);?>" alt="" class="digital-t --1" />
    <?endif;?>
    <img src="<?=$digitalImageSrc($digitalConfig['images']['2']);?>" alt="" class="digital-t --2" />
    <div
        class="digital-t --3 wow fadeInRight"
        data-wow-duration="1.2s"
        style="visibility: visible; animation-duration: 1.2s; animation-name: fadeInRight"
    >
        <img src="<?=$digitalImageSrc($digitalConfig['images']['3']);?>" alt="" class="digital-t --3 --img" />
    </div>
    <div
        class="digital-t --4 wow fadeInLeft"
        data-wow-duration="1.5s"
        style="visibility: visible; animation-duration: 1.5s; animation-name: fadeInLeft"
    >
        <img src="<?=$digitalImageSrc($digitalConfig['images']['4']);?>" alt="" class="digital-t --4 --img" />
    </div>
    <div class="container digital__c">
        <div class="digital__wrap">
            <div class="digital__text">
                <?if($digitalMain['TYPE'] === 'HTML'):?><?=$digitalMain['TEXT'];?><?else:?><?=nl2br(htmlspecialcharsbx($digitalMain['TEXT']));?><?endif;?>
            </div>
            <?if($digitalDop['TEXT'] !== ''):?>
            <div class="digital__sub">
                <?if($digitalDop['TYPE'] === 'HTML'):?><?=$digitalDop['TEXT'];?><?else:?><?=nl2br(htmlspecialcharsbx($digitalDop['TEXT']));?><?endif;?>
            </div>
            <?endif;?>
        </div>
        <a href="#form" class="digital__btn btn">
            <span> Обсудить проект </span>
        </a>
    </div>
</section>
<?endif;?>

<!-- DIGITAL BLOCK END -->

<!-- DEV FEATURES BLOCK START -->

<?
$GLOBALS['serviceFeaturesFilter'] = [
    '=PROPERTY_SERVICE' => (int)$arResult['ID'],
];

$APPLICATION->IncludeComponent(
    "bitrix:news.list",
    "service_features",
    [
        "IBLOCK_TYPE" => "products",
        "IBLOCK_ID" => "20",
        "NEWS_COUNT" => "50",
        "SORT_BY1" => "SORT",
        "SORT_ORDER1" => "ASC",
        "SORT_BY2" => "ID",
        "SORT_ORDER2" => "ASC",
        "FIELD_CODE" => ["ID", "NAME"],
        "PROPERTY_CODE" => ["ICON", "SERVICE", "FEATURE_TITLE", "FEATURE_TEXT"],
        "FILTER_NAME" => "serviceFeaturesFilter",
        "CHECK_DATES" => "Y",
        "CACHE_TYPE" => "A",
        "CACHE_TIME" => "36000000",
        "CACHE_FILTER" => "Y",
        "CACHE_GROUPS" => "Y",
        "SET_TITLE" => "N",
        "SET_BROWSER_TITLE" => "N",
        "SET_META_KEYWORDS" => "N",
        "SET_META_DESCRIPTION" => "N",
        "INCLUDE_IBLOCK_INTO_CHAIN" => "N",
        "ADD_SECTIONS_CHAIN" => "N",
        "DISPLAY_TOP_PAGER" => "N",
        "DISPLAY_BOTTOM_PAGER" => "N",
    ],
    false
);
?>

<!-- DEV FEATURES BLOCK END -->

<!-- HOW BLOCK START -->
<?
$GLOBALS['serviceHowStepsFilter'] = [
    '=PROPERTY_SERVICE' => (int)$arResult['ID'],
];

$APPLICATION->IncludeComponent(
    "bitrix:news.list",
    "service_how_steps",
    [
        "IBLOCK_TYPE" => "products",
        "IBLOCK_ID" => "21",
        "NEWS_COUNT" => "100",
        "SORT_BY1" => "SORT",
        "SORT_ORDER1" => "ASC",
        "SORT_BY2" => "ID",
        "SORT_ORDER2" => "ASC",
        "FIELD_CODE" => ["ID", "NAME"],
        "PROPERTY_CODE" => ["SERVICE", "STEP_TITLE", "STEP_TEXT"],
        "FILTER_NAME" => "serviceHowStepsFilter",
        "CHECK_DATES" => "Y",
        "CACHE_TYPE" => "A",
        "CACHE_TIME" => "36000000",
        "CACHE_FILTER" => "Y",
        "CACHE_GROUPS" => "Y",
        "SET_TITLE" => "N",
        "SET_BROWSER_TITLE" => "N",
        "SET_META_KEYWORDS" => "N",
        "SET_META_DESCRIPTION" => "N",
        "INCLUDE_IBLOCK_INTO_CHAIN" => "N",
        "ADD_SECTIONS_CHAIN" => "N",
        "DISPLAY_TOP_PAGER" => "N",
        "DISPLAY_BOTTOM_PAGER" => "N",
        "HOW_TITLE_TEXT" => $howTitle['TEXT'],
        "HOW_TITLE_TYPE" => $howTitle['TYPE'],
    ],
    false
);
?>
<!-- HOW BLOCK END -->

<!-- CASES BLOCK START -->

<?
$caseAreaIds = array_values(array_filter(array_map(
    'intval',
    (array)($arResult['PROPERTIES']['CASE_AREAS']['VALUE'] ?? [])
)));

if ($caseAreaIds):
    $GLOBALS['serviceCasesFilter'] = [
        '=PROPERTY_AREAS' => $caseAreaIds,
    ];

    $APPLICATION->IncludeComponent(
        "bitrix:news.list",
        "service_cases",
        [
            "IBLOCK_TYPE" => "products",
            "IBLOCK_ID" => "2",
            "NEWS_COUNT" => "999",
            "SORT_BY1" => "SORT",
            "SORT_ORDER1" => "ASC",
            "SORT_BY2" => "ID",
            "SORT_ORDER2" => "DESC",
            "FIELD_CODE" => ["ID", "NAME", "PREVIEW_TEXT", "PREVIEW_PICTURE", "DETAIL_PAGE_URL"],
            "PROPERTY_CODE" => ["AREAS", "SUBJECTS", "ACHIEVEMENTS"],
            "FILTER_NAME" => "serviceCasesFilter",
            "CHECK_DATES" => "Y",
            "CACHE_TYPE" => "A",
            "CACHE_TIME" => "36000000",
            "CACHE_FILTER" => "Y",
            "CACHE_GROUPS" => "Y",
            "SET_TITLE" => "N",
            "SET_BROWSER_TITLE" => "N",
            "SET_META_KEYWORDS" => "N",
            "SET_META_DESCRIPTION" => "N",
            "INCLUDE_IBLOCK_INTO_CHAIN" => "N",
            "ADD_SECTIONS_CHAIN" => "N",
            "DISPLAY_TOP_PAGER" => "N",
            "DISPLAY_BOTTOM_PAGER" => "N",
        ],
        false
    );
endif;
?>

<!-- CASES BLOCK END -->

<!-- STAGES BLOCK START -->
<?
$GLOBALS['serviceWorkStagesFilter'] = [
    '=PROPERTY_SERVICE' => (int)$arResult['ID'],
];

$APPLICATION->IncludeComponent(
    "bitrix:news.list",
    "service_work_stages",
    [
        "IBLOCK_TYPE" => "products",
        "IBLOCK_ID" => "22",
        "NEWS_COUNT" => "100",
        "SORT_BY1" => "SORT",
        "SORT_ORDER1" => "ASC",
        "SORT_BY2" => "ID",
        "SORT_ORDER2" => "ASC",
        "FIELD_CODE" => ["ID", "NAME"],
        "PROPERTY_CODE" => ["SERVICE", "STAGE_TITLE", "STAGE_DESC"],
        "FILTER_NAME" => "serviceWorkStagesFilter",
        "CHECK_DATES" => "Y",
        "CACHE_TYPE" => "A",
        "CACHE_TIME" => "36000000",
        "CACHE_FILTER" => "Y",
        "CACHE_GROUPS" => "Y",
        "SET_TITLE" => "N",
        "SET_BROWSER_TITLE" => "N",
        "SET_META_KEYWORDS" => "N",
        "SET_META_DESCRIPTION" => "N",
        "INCLUDE_IBLOCK_INTO_CHAIN" => "N",
        "ADD_SECTIONS_CHAIN" => "N",
        "DISPLAY_TOP_PAGER" => "N",
        "DISPLAY_BOTTOM_PAGER" => "N",
    ],
    false
);
?>

<!-- STAGES BLOCK END -->

<!-- INFORMATION BLOCK START -->
<?if($serviceMaketActive && $serviceMaketContent['TEXT'] !== ''):?>
<section class="service-maket">
    <?if($serviceMaketContent['TYPE'] === 'HTML'):?>
        <?=$serviceMaketContent['TEXT'];?>
    <?else:?>
        <?=nl2br(htmlspecialcharsbx($serviceMaketContent['TEXT']));?>
    <?endif;?>
</section>
<?endif;?>
<!-- INFORMATION BLOCK END -->

<!-- MORE SERVICE BLOCK START -->

<?
$GLOBALS['serviceMoreServicesFilter'] = [
    '=PROPERTY_SERVICE' => (int)$arResult['ID'],
];

$APPLICATION->IncludeComponent(
    "bitrix:news.list",
    "service_more_services",
    [
        "IBLOCK_TYPE" => "products",
        "IBLOCK_ID" => "23",
        "NEWS_COUNT" => "100",
        "SORT_BY1" => "SORT",
        "SORT_ORDER1" => "ASC",
        "SORT_BY2" => "ID",
        "SORT_ORDER2" => "ASC",
        "FIELD_CODE" => ["ID", "NAME"],
        "PROPERTY_CODE" => ["SERVICE", "ITEM_TITLE", "ITEM_DESC", "ITEM_LINK"],
        "FILTER_NAME" => "serviceMoreServicesFilter",
        "CHECK_DATES" => "Y",
        "CACHE_TYPE" => "A",
        "CACHE_TIME" => "36000000",
        "CACHE_FILTER" => "Y",
        "CACHE_GROUPS" => "Y",
        "SET_TITLE" => "N",
        "SET_BROWSER_TITLE" => "N",
        "SET_META_KEYWORDS" => "N",
        "SET_META_DESCRIPTION" => "N",
        "INCLUDE_IBLOCK_INTO_CHAIN" => "N",
        "ADD_SECTIONS_CHAIN" => "N",
        "DISPLAY_TOP_PAGER" => "N",
        "DISPLAY_BOTTOM_PAGER" => "N",
    ],
    false
);
?>

<!-- MORE SERVICE BLOCK END -->

<!-- REVIEWS BLOCK START -->

<?$APPLICATION->IncludeComponent(
	"bitrix:news.list",
	"homepage_reviews",
	Array(
		"BLOCK_TITLE" => " <span>Истории успеха — </span> <br>несколько отзывов довольных клиентов!",
		"ACTIVE_DATE_FORMAT" => "d.m.Y",
		"ADD_SECTIONS_CHAIN" => "N",
		"AJAX_MODE" => "N",
		"AJAX_OPTION_ADDITIONAL" => "",
		"AJAX_OPTION_HISTORY" => "N",
		"AJAX_OPTION_JUMP" => "N",
		"AJAX_OPTION_STYLE" => "N",
		"CACHE_FILTER" => "Y",
		"CACHE_GROUPS" => "Y",
		"CACHE_TIME" => "36000000",
		"CACHE_TYPE" => "A",
		"CHECK_DATES" => "Y",
		"DETAIL_URL" => "",
		"DISPLAY_BOTTOM_PAGER" => "N",
		"DISPLAY_DATE" => "N",
		"DISPLAY_NAME" => "N",
		"DISPLAY_PICTURE" => "Y",
		"DISPLAY_PREVIEW_TEXT" => "Y",
		"DISPLAY_TOP_PAGER" => "N",
		"FIELD_CODE" => array("ID", "CODE", "NAME", "SORT", "PREVIEW_PICTURE", "PREVIEW_TEXT"),
		"FILTER_NAME" => "",
		"HIDE_LINK_WHEN_NO_DETAIL" => "N",
		"IBLOCK_ID" => "7",
		"IBLOCK_TYPE" => "content",
		"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
		"INCLUDE_SUBSECTIONS" => "N",
		"MESSAGE_404" => "",
		"NEWS_COUNT" => "12",
		"PAGER_BASE_LINK_ENABLE" => "N",
		"PAGER_DESC_NUMBERING" => "N",
		"PAGER_DESC_NUMBERING_CACHE_TIME" => "36000",
		"PAGER_SHOW_ALL" => "N",
		"PAGER_SHOW_ALWAYS" => "N",
		"PAGER_TEMPLATE" => ".default",
		"PAGER_TITLE" => "Новости",
		"PARENT_SECTION" => "",
		"PARENT_SECTION_CODE" => "",
		"PREVIEW_TRUNCATE_LEN" => "",
		"PROPERTY_CODE" => array("CLIENT", "AUTHOR", "POST"),
		"SET_BROWSER_TITLE" => "N",
		"SET_LAST_MODIFIED" => "N",
		"SET_META_DESCRIPTION" => "N",
		"SET_META_KEYWORDS" => "N",
		"SET_STATUS_404" => "N",
		"SET_TITLE" => "N",
		"SHOW_404" => "N",
		"SORT_BY1" => "ACTIVE_FROM",
		"SORT_BY2" => "SORT",
		"SORT_ORDER1" => "DESC",
		"SORT_ORDER2" => "ASC",
		"STRICT_SECTION_CHECK" => "N"
	)
);?>
<!-- REVIEW BLOCK END -->
