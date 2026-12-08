<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (!\Bitrix\Main\Loader::includeModule('iblock')) {
    throw new RuntimeException('The iblock module is unavailable.');
}

$propertyFields = [
    'IBLOCK_ID' => 10,
    'NAME' => 'Достижения для первого экрана',
    'CODE' => 'HERO_ACHIEVEMENTS',
    'PROPERTY_TYPE' => 'E',
    'LINK_IBLOCK_ID' => 4,
    'MULTIPLE' => 'Y',
    'MULTIPLE_CNT' => 3,
    'SORT' => 120,
    'ACTIVE' => 'Y',
];

$existing = CIBlockProperty::GetList([], [
    'IBLOCK_ID' => $propertyFields['IBLOCK_ID'],
    'CODE' => $propertyFields['CODE'],
])->Fetch();

if ($existing) {
    if ($existing['PROPERTY_TYPE'] !== 'E'
        || $existing['MULTIPLE'] !== 'Y'
        || (int)$existing['LINK_IBLOCK_ID'] !== 4) {
        throw new RuntimeException('HERO_ACHIEVEMENTS exists with incompatible settings.');
    }

    echo "HERO_ACHIEVEMENTS already exists.\n";
    exit;
}

$property = new CIBlockProperty();
$propertyId = $property->Add($propertyFields);

if (!$propertyId) {
    throw new RuntimeException($property->LAST_ERROR ?: 'Failed to create HERO_ACHIEVEMENTS.');
}

echo "Created HERO_ACHIEVEMENTS property #{$propertyId}.\n";
