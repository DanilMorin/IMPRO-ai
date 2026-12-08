<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$prepareHtmlProperty = static function (array $property): array {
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

foreach ($arResult['ITEMS'] as &$item) {
    $item['STAGE_TITLE'] = $prepareHtmlProperty($item['PROPERTIES']['STAGE_TITLE'] ?? []);
    $item['STAGE_DESC'] = $prepareHtmlProperty($item['PROPERTIES']['STAGE_DESC'] ?? []);
}
unset($item);
