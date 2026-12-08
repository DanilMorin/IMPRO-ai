<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$serviceVariantsClass = $serviceSectionCode === 'design' ? 'dev-vars dev-vars--design' : 'dev-vars';
$serviceVariantItemClass = $serviceSectionCode === 'design' ? 'dev-vars-item dev-vars-item--design' : 'dev-vars-item';
$GLOBALS['serviceVariantsSectionClass'] = $serviceVariantsClass;
$GLOBALS['serviceVariantItemClass'] = $serviceVariantItemClass;
$serviceVariantCardLists = [
    'integration' => [
        'CRM' => ['Bitrix24', 'AmoCRM', 'Мегаплан', 'RetailCRM'],
        'Сервисы веб-аналитики' => ['Яндекс Метрика', 'Google Analytics', 'Adobe Analytics'],
        'Сервисы бронирования' => ['YCLIENTS', 'TravelLine', 'Bnovo'],
        'Интернет-эквайринг' => ['Т-Банк', 'Сбербанк', 'АльфаБанк', 'Банк Точка'],
    ],
    'promotion' => [
        'Контекстная реклама' => ['ЯндексДирект', 'GoogleAds'],
        'Таргетированная реклама' => ['VKAds', 'TelegramAds', 'MyTarget'],
        'SMM-продвижение' => ['Telegram', 'ВКонтакте'],
        'Создание контента' => ['Копирайтинг', 'Графический контент', 'Видео', 'Транскрибация'],
    ],
];
$serviceVariantTitles = [
    'web' => [
        'Дизайн сайта' => 'Дизайн под верстку',
    ],
    'design' => [
        'Фирменный стиль' => 'Фирменный стиль и брендбук',
        'Логотипы' => 'Разработка логотипа',
        'Презентация' => 'Презентации и гайды',
    ],
];

$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'service_section_variants',
    [
        'IBLOCK_TYPE' => 'products',
        'IBLOCK_ID' => 10,
        'NEWS_COUNT' => 999,
        'SORT_BY1' => 'SORT',
        'SORT_ORDER1' => 'ASC',
        'SORT_BY2' => 'ID',
        'SORT_ORDER2' => 'ASC',
        'FIELD_CODE' => ['ID', 'NAME', 'PREVIEW_TEXT', 'DETAIL_PAGE_URL'],
        'PROPERTY_CODE' => ['MIN_PRICE'],
        'CARD_LISTS' => $serviceVariantCardLists[$serviceSectionLayout] ?? [],
        'ITEM_TITLES' => $serviceVariantTitles[$serviceSectionLayout] ?? [],
        'SHOW_INTEGRATION_CTA' => $serviceSectionLayout === 'integration' ? 'Y' : 'N',
        'PARENT_SECTION' => (int)($serviceCurrentSection['ID'] ?? 0),
        'INCLUDE_SUBSECTIONS' => 'Y',
        'CHECK_DATES' => 'Y',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '36000000',
        'CACHE_FILTER' => 'Y',
        'CACHE_GROUPS' => 'Y',
        'SET_TITLE' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'N',
    ],
    false
);
