<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$caseAreaIds = array_values(array_unique(array_filter(array_map(
    'intval',
    (array)($serviceCurrentSection['UF_CASE_AREAS'] ?? [])
))));
$showEmptyCasesFooter = $showEmptyCasesFooter ?? true;
if (!$caseAreaIds && !$showEmptyCasesFooter) {
    return;
}
$GLOBALS['serviceSectionCasesFilter'] = $caseAreaIds
    ? ['=PROPERTY_AREAS' => $caseAreaIds]
    : ['ID' => 0];
$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'service_cases',
    [
        'IBLOCK_TYPE' => 'products',
        'IBLOCK_ID' => 2,
        'NEWS_COUNT' => 12,
        'SORT_BY1' => 'SORT',
        'SORT_ORDER1' => 'ASC',
        'SORT_BY2' => 'ID',
        'SORT_ORDER2' => 'DESC',
        'FIELD_CODE' => ['ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'DETAIL_PAGE_URL'],
        'PROPERTY_CODE' => ['AREAS', 'SUBJECTS', 'ACHIEVEMENTS'],
        'FILTER_NAME' => 'serviceSectionCasesFilter',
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
        'SHOW_EMPTY_FOOTER' => $showEmptyCasesFooter ? 'Y' : 'N',
        'WRAPPER_CLASS' => $serviceSectionCode === 'promotion' ? 'cases cases--inner' : 'cases cases--service-maket',
        'CASES_TITLE' => $serviceSectionCode === 'promotion'
            ? 'Настраиваем кампании, анализируем трафик, привлекаем клиентов.'
            : '',
    ],
    false
);
