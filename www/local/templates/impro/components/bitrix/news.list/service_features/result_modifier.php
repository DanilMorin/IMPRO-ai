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
    $item['FEATURE_TITLE'] = $prepareHtmlProperty($item['PROPERTIES']['FEATURE_TITLE'] ?? []);
    $item['FEATURE_TEXT'] = $prepareHtmlProperty($item['PROPERTIES']['FEATURE_TEXT'] ?? []);

    $iconId = (int)($item['PROPERTIES']['ICON']['VALUE'] ?? 0);
    $item['ICON_SRC'] = $iconId > 0 ? (string)CFile::GetPath($iconId) : '';
}
unset($item);
