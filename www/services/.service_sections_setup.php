<?php

// Запуск из консоли сервера или из админки («Командная PHP-строка»), см. blog_services_deploy.md.
$runFromAdmin = PHP_SAPI !== 'cli' && defined('B_PROLOG_INCLUDED') && B_PROLOG_INCLUDED === true
    && isset($USER) && $USER instanceof CUser && $USER->CanDoOperation('edit_php');
if (PHP_SAPI !== 'cli' && !$runFromAdmin) {
    http_response_code(404);
    exit;
}

if (!$runFromAdmin) {
    $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
}

if (!\Bitrix\Main\Loader::includeModule('iblock')) {
    throw new RuntimeException('The iblock module is unavailable.');
}

$entityId = 'IBLOCK_10_SECTION';
$fieldName = 'UF_CASE_AREAS';
$field = CUserTypeEntity::GetList([], [
    'ENTITY_ID' => $entityId,
    'FIELD_NAME' => $fieldName,
])->Fetch();

if (!$field) {
    $userType = new CUserTypeEntity();
    $fieldId = $userType->Add([
        'ENTITY_ID' => $entityId,
        'FIELD_NAME' => $fieldName,
        'USER_TYPE_ID' => 'iblock_element',
        'XML_ID' => $fieldName,
        'SORT' => 500,
        'MULTIPLE' => 'Y',
        'MANDATORY' => 'N',
        'SHOW_FILTER' => 'N',
        'SHOW_IN_LIST' => 'Y',
        'EDIT_IN_LIST' => 'Y',
        'IS_SEARCHABLE' => 'N',
        'SETTINGS' => ['IBLOCK_ID' => 1],
        'EDIT_FORM_LABEL' => ['ru' => 'Направления кейсов', 'en' => 'Case directions'],
        'LIST_COLUMN_LABEL' => ['ru' => 'Направления кейсов', 'en' => 'Case directions'],
        'LIST_FILTER_LABEL' => ['ru' => 'Направления кейсов', 'en' => 'Case directions'],
    ]);
    if (!$fieldId) {
        throw new RuntimeException($userType->LAST_ERROR ?: 'Failed to create UF_CASE_AREAS.');
    }
    echo "Created {$fieldName} user field #{$fieldId}.\n";
} elseif (($field['USER_TYPE_ID'] ?? '') !== 'iblock_element'
    || ($field['MULTIPLE'] ?? 'N') !== 'Y'
    || (int)($field['SETTINGS']['IBLOCK_ID'] ?? 0) !== 1) {
    throw new RuntimeException("{$fieldName} exists with incompatible settings.");
} else {
    echo "{$fieldName} already exists.\n";
}

$sectionMap = [
    'web' => 'Сайты',
    'design' => 'Дизайн',
    'integrations' => 'Интеграции',
    'promotion' => 'Продвижение',
];
$sections = [];
$sectionResult = CIBlockSection::GetList([], ['IBLOCK_ID' => 10], false, ['ID', 'CODE', 'NAME', $fieldName]);
while ($section = $sectionResult->Fetch()) {
    $sections[(string)$section['CODE']] = $section;
}

foreach ($sectionMap as $sectionCode => $areaName) {
    if (!isset($sections[$sectionCode])) {
        echo "Skipped missing service section {$sectionCode}.\n";
        continue;
    }

    $currentValue = $sections[$sectionCode][$fieldName] ?? [];
    if (!empty($currentValue)) {
        echo "Kept existing {$fieldName} values for {$sectionCode}.\n";
        continue;
    }

    $area = CIBlockElement::GetList([], [
        'IBLOCK_ID' => 1,
        'ACTIVE' => 'Y',
        '=NAME' => $areaName,
    ], false, ['nTopCount' => 1], ['ID', 'NAME'])->Fetch();
    if (!$area) {
        echo "Skipped {$sectionCode}: case direction '{$areaName}' was not found.\n";
        continue;
    }

    $section = new CIBlockSection();
    if (!$section->Update((int)$sections[$sectionCode]['ID'], [$fieldName => [(int)$area['ID']]])) {
        throw new RuntimeException($section->LAST_ERROR ?: "Failed to set {$fieldName} for {$sectionCode}.");
    }
    echo "Linked {$sectionCode} to {$areaName} (#{$area['ID']}).\n";
}
