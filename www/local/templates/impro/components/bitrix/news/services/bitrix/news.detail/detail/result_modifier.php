<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$achievementIds = array_values(array_unique(array_filter(array_map(
    'intval',
    (array)($arResult['PROPERTIES']['HERO_ACHIEVEMENTS']['VALUE'] ?? [])
))));

$arResult['HERO_ACHIEVEMENTS'] = [];

if (!$achievementIds) {
    return;
}

$achievements = [];
$elements = CIBlockElement::GetList(
    [],
    ['IBLOCK_ID' => 4, 'ID' => $achievementIds, 'ACTIVE' => 'Y'],
    false,
    false,
    ['ID', 'NAME', 'PREVIEW_TEXT', 'DETAIL_TEXT', 'PROPERTY_ICON']
);

while ($element = $elements->Fetch()) {
    $iconId = (int)($element['PROPERTY_ICON_VALUE'] ?? 0);
    $achievements[(int)$element['ID']] = [
        'NAME' => (string)$element['NAME'],
        'TITLE' => trim((string)$element['PREVIEW_TEXT']),
        'DESCRIPTION' => trim((string)$element['DETAIL_TEXT']),
        'ICON' => $iconId > 0 ? (string)CFile::GetPath($iconId) : '',
    ];
}

foreach ($achievementIds as $achievementId) {
    if (isset($achievements[$achievementId])) {
        $arResult['HERO_ACHIEVEMENTS'][] = $achievements[$achievementId];
    }
}
