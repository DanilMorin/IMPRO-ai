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
    $item['ITEM_TITLE'] = $prepareHtmlProperty($item['PROPERTIES']['ITEM_TITLE'] ?? []);
    $item['ITEM_DESC'] = $prepareHtmlProperty($item['PROPERTIES']['ITEM_DESC'] ?? []);
    $item['ITEM_LINK'] = trim((string)($item['PROPERTIES']['ITEM_LINK']['VALUE'] ?? ''));
}
unset($item);
