<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arResult['AREAS'] = [];
$arResult['SUBJECTS'] = [];
$arResult['ACHIEVEMENTS'] = [];
$areas = CIBlockElement::GetList(
    [],
    ['IBLOCK_ID' => 1, 'ACTIVE' => 'Y'],
    false,
    false,
    ['ID', 'CODE', 'NAME']
);
while ($area = $areas->Fetch()) {
    $arResult['AREAS'][(int)$area['ID']] = [
        'CODE' => $area['CODE'],
        'NAME' => $area['NAME'],
    ];
}

$subjects = CIBlockElement::GetList(
    [],
    ['IBLOCK_ID' => 12, 'ACTIVE' => 'Y'],
    false,
    false,
    ['ID', 'CODE', 'NAME']
);
while ($subject = $subjects->Fetch()) {
    $arResult['SUBJECTS'][(int)$subject['ID']] = [
        'CODE' => $subject['CODE'],
        'NAME' => $subject['NAME'],
    ];
}

$achievements = CIBlockElement::GetList(
    [],
    ['IBLOCK_ID' => 4, 'ACTIVE' => 'Y'],
    false,
    false,
    ['ID', 'CODE', 'NAME', 'PROPERTY_ICON']
);
while ($achievement = $achievements->Fetch()) {
    $iconId = (int)$achievement['PROPERTY_ICON_VALUE'];
    $arResult['ACHIEVEMENTS'][(int)$achievement['ID']] = [
        'NAME' => $achievement['NAME'],
        'ICON' => $iconId > 0 ? (string)CFile::GetPath($iconId) : '',
    ];
}
