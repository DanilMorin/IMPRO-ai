<?php

// Заполняет страницы услуг из services/.service_pages_data через штатный API инфоблоков.
// Запуск: php services/.service_pages_import.php [--dry-run] [--only=landing,seo] [--offset=0 --limit=10]
// Из админки — «Командная PHP-строка», аргументы в $importArgs, см. blog_services_deploy.md.
$runFromAdmin = PHP_SAPI !== 'cli' && defined('B_PROLOG_INCLUDED') && B_PROLOG_INCLUDED === true
    && isset($USER) && $USER instanceof CUser && $USER->CanDoOperation('edit_php');
if (PHP_SAPI !== 'cli' && !$runFromAdmin) {
    http_response_code(404);
    exit;
}

if (!$runFromAdmin) {
    $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
    $_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = 'impro.local';
    $_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/services/.service_pages_import.php';
    define('NO_KEEP_STATISTIC', true);
    define('NOT_CHECK_PERMISSIONS', true);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
}
$arguments = $runFromAdmin ? array_values((array)($importArgs ?? [])) : $argv;

if (!\Bitrix\Main\Loader::includeModule('iblock')) {
    throw new RuntimeException('The iblock module is unavailable.');
}

const SERVICES_IBLOCK = 10;
const FEATURES_IBLOCK = 20;
const HOW_IBLOCK = 21;
const STAGES_IBLOCK = 22;
const MORE_IBLOCK = 23;
const AREAS_IBLOCK = 1;
const TEMP_PRICE = 1;

$dryRun = in_array('--dry-run', $arguments, true);
$only = [];
$offset = 0;
$limit = null;
foreach ($arguments as $argument) {
    if (strpos($argument, '--only=') === 0) {
        $only = array_filter(array_map('trim', explode(',', substr($argument, 7))));
    } elseif (strpos($argument, '--offset=') === 0) {
        $offset = max(0, (int)substr($argument, 9));
    } elseif (strpos($argument, '--limit=') === 0) {
        $limit = max(1, (int)substr($argument, 8));
    }
}

$dataDir = __DIR__ . '/.service_pages_data';
$backupDir = $_SERVER['DOCUMENT_ROOT'] . '/tests/artifacts/services/before-import';
$registry = require $dataDir . '/_registry.php';

// ---------------------------------------------------------------- данные
$pages = [];
foreach (glob($dataDir . '/pages_*.php') ?: [] as $file) {
    $chunk = require $file;
    if (!is_array($chunk)) {
        throw new RuntimeException('Data file must return an array: ' . basename($file));
    }
    foreach ($chunk as $code => $page) {
        if (isset($pages[$code])) {
            throw new RuntimeException('Duplicate page data: ' . $code);
        }
        $pages[$code] = $page;
    }
}

$registryByCode = [];
foreach ($registry['services'] as $index => $service) {
    if (isset($registryByCode[$service['code']])) {
        throw new RuntimeException('Duplicate registry code: ' . $service['code']);
    }
    $registryByCode[$service['code']] = $service + ['index' => $index, 'url' => '/services/' . $service['section'] . '/' . $service['code'] . '/'];
}

$areaCodes = [];
$areaResult = CIBlockElement::GetList([], ['IBLOCK_ID' => AREAS_IBLOCK], false, false, ['ID', 'CODE']);
while ($area = $areaResult->Fetch()) {
    $areaCodes[(string)$area['CODE']] = (int)$area['ID'];
}

$requireText = static function ($value, string $label): string {
    if (!is_string($value) || trim($value) === '') {
        throw new RuntimeException('Empty text: ' . $label);
    }
    return trim($value);
};
$requirePairs = static function ($rows, string $label, int $min, int $max, int $width) use ($requireText): array {
    if (!is_array($rows) || count($rows) < $min || count($rows) > $max) {
        throw new RuntimeException("{$label}: expected {$min}-{$max} rows");
    }
    $result = [];
    foreach (array_values($rows) as $index => $row) {
        if (!is_array($row) || count($row) !== $width) {
            throw new RuntimeException("{$label}[{$index}]: expected {$width} columns");
        }
        $result[] = array_map(static fn($value, $column) => $requireText($value, "{$label}[{$index}][{$column}]"), array_values($row), array_keys(array_values($row)));
    }
    return $result;
};

$validated = [];
foreach ($registryByCode as $code => $service) {
    if (!isset($pages[$code])) {
        throw new RuntimeException('No content for registry service: ' . $code);
    }
    $page = $pages[$code];
    $item = [
        'name' => $requireText($page['name'] ?? null, "$code.name"),
        'seo_title' => $requireText($page['seo_title'] ?? null, "$code.seo_title"),
        'seo_description' => $requireText($page['seo_description'] ?? null, "$code.seo_description"),
        'hero_text' => $requireText($page['hero_text'] ?? null, "$code.hero_text"),
        'digital_main' => $requireText($page['digital_main'] ?? null, "$code.digital_main"),
        'digital_dop' => $requireText($page['digital_dop'] ?? null, "$code.digital_dop"),
        'features' => $requirePairs($page['features'] ?? null, "$code.features", 3, 4, 2),
        'how_title' => $requireText($page['how_title'] ?? null, "$code.how_title"),
        'how' => $requirePairs($page['how'] ?? null, "$code.how", 4, 4, 2),
        'stages' => $requirePairs($page['stages'] ?? null, "$code.stages", 4, 4, 2),
        'faq_title' => $requireText($page['faq_title'] ?? null, "$code.faq_title"),
        'faq' => $requirePairs($page['faq'] ?? null, "$code.faq", 5, 7, 2),
        'more' => $requirePairs($page['more'] ?? null, "$code.more", 3, 3, 3),
        'price_cards' => isset($page['price_cards']) ? $requirePairs($page['price_cards'], "$code.price_cards", 1, 6, 2) : [],
        'case_areas' => [],
    ];
    foreach ($item['more'] as $row) {
        if (!isset($registryByCode[$row[2]])) {
            throw new RuntimeException("$code.more: unknown service link '{$row[2]}'");
        }
    }
    foreach ((array)($page['case_areas'] ?? []) as $areaCode) {
        if (!isset($areaCodes[$areaCode])) {
            throw new RuntimeException("$code.case_areas: unknown area '$areaCode'");
        }
        $item['case_areas'][] = $areaCodes[$areaCode];
    }
    $validated[$code] = $item;
}
foreach (array_diff(array_keys($pages), array_keys($registryByCode)) as $extra) {
    throw new RuntimeException('Content without registry entry: ' . $extra);
}
foreach ($only as $code) {
    if (!isset($validated[$code])) {
        throw new RuntimeException('Unknown --only code: ' . $code);
    }
}

// ---------------------------------------------------------------- разделы
$sectionIds = [];
$sectionRows = CIBlockSection::GetList([], ['IBLOCK_ID' => SERVICES_IBLOCK], false, ['ID', 'CODE']);
while ($row = $sectionRows->Fetch()) {
    $sectionIds[(string)$row['CODE']] = (int)$row['ID'];
}
foreach (['web', 'design', 'integrations', 'promotion'] as $requiredSection) {
    if (!isset($sectionIds[$requiredSection])) {
        throw new RuntimeException('Missing section: ' . $requiredSection);
    }
}
foreach ($registry['sections'] as $sectionCode => $sectionData) {
    if (isset($sectionIds[$sectionCode])) {
        echo "Section {$sectionCode}: exists (#{$sectionIds[$sectionCode]}).\n";
        continue;
    }
    if ($dryRun) {
        echo "Section {$sectionCode}: would be created.\n";
        $sectionIds[$sectionCode] = 0;
        continue;
    }
    $section = new CIBlockSection();
    $sectionId = (int)$section->Add([
        'IBLOCK_ID' => SERVICES_IBLOCK,
        'ACTIVE' => 'Y',
        'CODE' => $sectionCode,
        'NAME' => $sectionData['NAME'],
        'SORT' => $sectionData['SORT'],
        'DESCRIPTION' => $sectionData['DESCRIPTION'],
        'DESCRIPTION_TYPE' => 'text',
        'UF_DIRECTION' => $areaCodes[$sectionData['DIRECTION']] ?? 0,
    ]);
    if (!$sectionId) {
        throw new RuntimeException('Unable to create section ' . $sectionCode . ': ' . $section->LAST_ERROR);
    }
    $sectionIds[$sectionCode] = $sectionId;
    echo "Section {$sectionCode}: created (#{$sectionId}).\n";
}

// ---------------------------------------------------------------- помощники
$textProperty = static fn(string $text): array => ['VALUE' => ['TEXT' => $text, 'TYPE' => 'TEXT']];

$readProperties = static function (int $iblockId, int $elementId): array {
    $element = CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId, 'ID' => $elementId], false, false)->GetNextElement();
    return $element ? $element->GetProperties() : [];
};

$dumpElement = static function (int $iblockId, int $elementId) use ($readProperties, $backupDir): array {
    $element = CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId, 'ID' => $elementId], false, false)->GetNextElement();
    $fields = $element->GetFields();
    $dump = ['FIELDS' => array_filter($fields, static fn($key) => $key[0] !== '~', ARRAY_FILTER_USE_KEY), 'PROPERTIES' => []];
    foreach ($readProperties($iblockId, $elementId) as $code => $property) {
        $value = $property['~VALUE'] ?? $property['VALUE'];
        if ($value === '' || $value === null || $value === []) {
            continue;
        }
        $entry = ['VALUE' => $value];
        if ($property['PROPERTY_TYPE'] === 'F') {
            $entry['FILES'] = [];
            foreach ((array)$property['VALUE'] as $fileId) {
                $file = CFile::GetFileArray((int)$fileId);
                if (!$file) {
                    continue;
                }
                $target = $backupDir . '/files/' . $fileId . '_' . basename($file['FILE_NAME']);
                if (!is_file($target)) {
                    copy($_SERVER['DOCUMENT_ROOT'] . $file['SRC'], $target);
                }
                $entry['FILES'][] = ['ID' => (int)$fileId, 'SRC' => $file['SRC'], 'BACKUP' => 'files/' . basename($target)];
            }
        }
        $dump['PROPERTIES'][$code] = $entry;
    }
    $dump['IPROPERTY_TEMPLATES'] = (new \Bitrix\Iblock\InheritedProperty\ElementTemplates($iblockId, $elementId))->findTemplates();
    return $dump;
};

$backupService = static function (int $serviceId, string $code) use ($dumpElement, $backupDir, $dryRun): void {
    $path = $backupDir . '/' . $serviceId . '-' . $code . '.json';
    if ($dryRun || is_file($path)) {
        return;
    }
    if (!is_dir($backupDir . '/files') && !mkdir($backupDir . '/files', 0775, true)) {
        throw new RuntimeException('Unable to create backup directory.');
    }
    $backup = ['SERVICE' => $dumpElement(SERVICES_IBLOCK, $serviceId), 'CHILDREN' => []];
    foreach ([FEATURES_IBLOCK, HOW_IBLOCK, STAGES_IBLOCK, MORE_IBLOCK] as $iblockId) {
        $children = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => $iblockId, '=PROPERTY_SERVICE' => $serviceId], false, false, ['ID']);
        while ($child = $children->Fetch()) {
            $backup['CHILDREN'][$iblockId][] = $dumpElement($iblockId, (int)$child['ID']);
        }
    }
    if (file_put_contents($path, json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) === false) {
        throw new RuntimeException('Unable to write backup: ' . $path);
    }
};

$buildFaq = static function (string $title, array $faq): string {
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    // Разметка повторяет первый блок образца «Лендинг»: заголовок и карточки «вопрос - ответ» (h4 + p).
    $html = "<!-- svc-faq:start -->\n<div class=\"service-maket__wrap\">\n<div class=\"service-maket__wrapper container\">\n"
        . '<div class="service-maket__title-block"><div class="service-maket__title-info"><h2 class="t-title-section-small">'
        . $escape($title) . "</h2></div></div>\n"
        . '<div class="service-maket__desc-block"><div class="service-maket__desc-quest"></div>'
        . '<div class="service-maket__desc-answer service-maket__desc-answer--items">' . "\n";
    foreach ($faq as [$question, $answer]) {
        $html .= '<div class="service-maket__desc-answer__item"><h4 class="t-text">' . $escape($question)
            . '</h4><p class="t-text-muted">' . $escape($answer) . "</p></div>\n";
    }
    return $html . "</div></div>\n</div>\n</div>\n<!-- svc-faq:end -->";
};

// Запасные иконки для карточек преимуществ берутся из страницы-образца «Лендинг».
$fallbackIcons = [];
$landing = CIBlockElement::GetList([], ['IBLOCK_ID' => SERVICES_IBLOCK, '=CODE' => 'landing'], false, false, ['ID'])->Fetch();
if ($landing) {
    $iconRows = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => FEATURES_IBLOCK, '=PROPERTY_SERVICE' => (int)$landing['ID']], false, false, ['ID']);
    while ($iconRow = $iconRows->Fetch()) {
        $iconProperty = $readProperties(FEATURES_IBLOCK, (int)$iconRow['ID'])['ICON']['VALUE'] ?? 0;
        $iconPath = (int)$iconProperty > 0 ? CFile::GetPath((int)$iconProperty) : '';
        if ($iconPath !== '' && is_file($_SERVER['DOCUMENT_ROOT'] . $iconPath)) {
            $fallbackIcons[] = $_SERVER['DOCUMENT_ROOT'] . $iconPath;
        }
    }
}
if (count($fallbackIcons) < 4) {
    throw new RuntimeException('Landing feature icons are required as fallback.');
}

$syncChildren = static function (int $iblockId, int $serviceId, string $code, string $type, array $rows, callable $properties) use ($fallbackIcons): void {
    $existing = [];
    $result = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => $iblockId, '=PROPERTY_SERVICE' => $serviceId], false, false, ['ID']);
    while ($row = $result->Fetch()) {
        $existing[] = (int)$row['ID'];
    }
    $element = new CIBlockElement();
    foreach (array_values($rows) as $index => $row) {
        $number = $index + 1;
        $fields = [
            'NAME' => mb_substr($row[0], 0, 255),
            'SORT' => $number * 100,
            'ACTIVE' => 'Y',
            'XML_ID' => 'svc_' . $code . '_' . $type . '_' . $number,
        ];
        $values = ['SERVICE' => $serviceId] + $properties($row);
        if (isset($existing[$index])) {
            $id = $existing[$index];
            if (!$element->Update($id, $fields)) {
                throw new RuntimeException("Unable to update {$type} #{$id}: " . $element->LAST_ERROR);
            }
            if ($iblockId === FEATURES_IBLOCK) {
                $currentIcon = CIBlockElement::GetProperty($iblockId, $id, [], ['CODE' => 'ICON'])->Fetch();
                if (empty($currentIcon['VALUE'])) {
                    $values['ICON'] = CFile::MakeFileArray($fallbackIcons[$index % 4]);
                }
            }
            CIBlockElement::SetPropertyValuesEx($id, $iblockId, $values);
        } else {
            if ($iblockId === FEATURES_IBLOCK) {
                $values['ICON'] = CFile::MakeFileArray($fallbackIcons[$index % 4]);
            }
            $id = (int)$element->Add($fields + ['IBLOCK_ID' => $iblockId, 'PROPERTY_VALUES' => $values]);
            if (!$id) {
                throw new RuntimeException("Unable to create {$type} for {$code}: " . $element->LAST_ERROR);
            }
        }
    }
    foreach (array_slice($existing, count($rows)) as $surplusId) {
        if (!CIBlockElement::Delete($surplusId)) {
            throw new RuntimeException("Unable to delete surplus {$type} #{$surplusId}.");
        }
    }
};

// ---------------------------------------------------------------- импорт
// Порция страниц в порядке реестра: из админки весь импорт может не уложиться во время выполнения запроса.
$selectedCodes = array_values(array_filter(array_keys($registryByCode), static fn($code) => !$only || in_array($code, $only, true)));
$totalSelected = count($selectedCodes);
$selectedCodes = array_slice($selectedCodes, $offset, $limit);
$report = [];
$tempPrice = [];
foreach ($registryByCode as $code => $service) {
    if (!in_array($code, $selectedCodes, true)) {
        continue;
    }
    $page = $validated[$code];
    $sectionId = $sectionIds[$service['section']];

    // Поиск существующего элемента и защита от дублей.
    $elementId = 0;
    if (!empty($service['id'])) {
        $row = CIBlockElement::GetList([], ['IBLOCK_ID' => SERVICES_IBLOCK, 'ID' => (int)$service['id']], false, false, ['ID', 'CODE'])->Fetch();
        $allowedCodes = array_filter([$code, $service['old_code'] ?? null]);
        if (!$row || !in_array($row['CODE'], $allowedCodes, true)) {
            throw new RuntimeException("Element #{$service['id']} does not match code '{$code}'.");
        }
        $elementId = (int)$row['ID'];
    } else {
        $rows = CIBlockElement::GetList([], ['IBLOCK_ID' => SERVICES_IBLOCK, '=CODE' => $code], false, false, ['ID', 'IBLOCK_SECTION_ID']);
        while ($row = $rows->Fetch()) {
            if ((int)$row['IBLOCK_SECTION_ID'] !== $sectionId || $elementId) {
                throw new RuntimeException("Code '{$code}' is already used by another element (#{$row['ID']}).");
            }
            $elementId = (int)$row['ID'];
        }
    }
    $isNew = $elementId === 0;

    if ($dryRun) {
        echo ($isNew ? 'would create' : "would update #{$elementId}") . " {$service['url']} | {$page['name']}\n";
        continue;
    }
    if (!$isNew) {
        $backupService($elementId, $code);
    }

    $currentProperties = $isNew ? [] : $readProperties(SERVICES_IBLOCK, $elementId);
    $maket = $currentProperties['SERVICE_MAKET_CONTENT']['~VALUE']['TEXT'] ?? '';
    $faqHtml = $buildFaq($page['faq_title'], $page['faq']);
    $maket = preg_match('~<!-- svc-faq:start -->.*?<!-- svc-faq:end -->~s', $maket)
        ? preg_replace_callback('~<!-- svc-faq:start -->.*?<!-- svc-faq:end -->~s', static fn() => $faqHtml, $maket)
        : trim($maket . "\n" . $faqHtml);
    $activeEnum = CIBlockPropertyEnum::GetList([], ['IBLOCK_ID' => SERVICES_IBLOCK, 'CODE' => 'SERVICE_MAKET_ACTIVE', 'XML_ID' => 'Y'])->Fetch();
    if (!$activeEnum) {
        throw new RuntimeException('Missing SERVICE_MAKET_ACTIVE value.');
    }

    $fields = [
        'NAME' => $page['name'],
        'ACTIVE' => 'Y',
        'CODE' => $code,
        'IBLOCK_SECTION_ID' => $sectionId,
        'IBLOCK_SECTION' => [$sectionId],
        'IPROPERTY_TEMPLATES' => [
            'ELEMENT_META_TITLE' => $page['seo_title'],
            'ELEMENT_META_DESCRIPTION' => $page['seo_description'],
        ],
    ];
    $properties = [
        'DOP_TEXT_TITLE' => $textProperty($page['hero_text']),
        'DIGITAL_MAIN_TEXT' => $textProperty($page['digital_main']),
        'DIGITAL_DOP_TEXT' => $textProperty($page['digital_dop']),
        'HOW_TITLE' => $textProperty($page['how_title']),
        'CASE_AREAS' => $page['case_areas'],
        'SERVICE_MAKET_CONTENT' => ['VALUE' => ['TEXT' => $maket, 'TYPE' => 'HTML']],
        'SERVICE_MAKET_ACTIVE' => (int)$activeEnum['ID'],
        // Блоки «мокапы» и «услуги с ценой» документом на этих страницах не предусмотрены.
        'MOCAP_TITLE' => '',
        'PRICE_SERVICE_TITLE' => $page['price_cards'] ? array_column($page['price_cards'], 0) : [],
        'PRICE_SERVICE_DESC' => $page['price_cards'] ? array_column($page['price_cards'], 1) : [],
        'PRICE_SERVICE_COST_VALUE' => [],
    ];

    $element = new CIBlockElement();
    if ($isNew) {
        $siblings = $registryByCode;
        $sort = 100 + 10 * count(array_filter($siblings, static fn($other) => $other['section'] === $service['section'] && $other['index'] <= $service['index']));
        $properties['PRICE'] = TEMP_PRICE;
        $properties['MIN_PRICE'] = TEMP_PRICE;
        unset($properties['MOCAP_TITLE'], $properties['PRICE_SERVICE_COST_VALUE']);
        if (!$page['price_cards']) {
            unset($properties['PRICE_SERVICE_TITLE'], $properties['PRICE_SERVICE_DESC']);
        }
        if (!$page['case_areas']) {
            unset($properties['CASE_AREAS']);
        }
        $elementId = (int)$element->Add($fields + [
            'IBLOCK_ID' => SERVICES_IBLOCK,
            'SORT' => $sort,
            'ACTIVE_FROM' => ConvertTimeStamp(time(), 'FULL'),
            'PROPERTY_VALUES' => $properties,
        ]);
        if (!$elementId) {
            throw new RuntimeException("Unable to create {$code}: " . $element->LAST_ERROR);
        }
        $tempPrice[] = $code;
    } else {
        if (!$element->Update($elementId, $fields)) {
            throw new RuntimeException("Unable to update {$code}: " . $element->LAST_ERROR);
        }
        $mockupDeletions = [];
        foreach ((array)($currentProperties['MOCAP_IMAGES']['PROPERTY_VALUE_ID'] ?? []) as $valueId) {
            $mockupDeletions[$valueId] = ['VALUE' => ['del' => 'Y']];
        }
        if ($mockupDeletions) {
            $properties['MOCAP_IMAGES'] = $mockupDeletions;
        }
        // SetPropertyValuesEx не очищает множественные свойства пустым массивом, для них нужен SetPropertyValues.
        foreach (['CASE_AREAS', 'PRICE_SERVICE_TITLE', 'PRICE_SERVICE_DESC', 'PRICE_SERVICE_COST_VALUE'] as $multipleCode) {
            if (isset($properties[$multipleCode]) && $properties[$multipleCode] === []) {
                CIBlockElement::SetPropertyValues($elementId, SERVICES_IBLOCK, false, $multipleCode);
                unset($properties[$multipleCode]);
            }
        }
        CIBlockElement::SetPropertyValuesEx($elementId, SERVICES_IBLOCK, $properties);
    }

    $syncChildren(FEATURES_IBLOCK, $elementId, $code, 'feature', $page['features'], static fn($row) => [
        'FEATURE_TITLE' => $textProperty($row[0]),
        'FEATURE_TEXT' => $textProperty($row[1]),
    ]);
    $syncChildren(HOW_IBLOCK, $elementId, $code, 'step', $page['how'], static fn($row) => [
        'STEP_TITLE' => $textProperty($row[0]),
        'STEP_TEXT' => $textProperty($row[1]),
    ]);
    $syncChildren(STAGES_IBLOCK, $elementId, $code, 'stage', $page['stages'], static fn($row) => [
        'STAGE_TITLE' => $textProperty($row[0]),
        'STAGE_DESC' => $textProperty($row[1]),
    ]);
    $syncChildren(MORE_IBLOCK, $elementId, $code, 'more', $page['more'], static fn($row) => [
        'ITEM_TITLE' => $textProperty($row[0]),
        'ITEM_DESC' => $textProperty($row[1]),
        'ITEM_LINK' => $registryByCode[$row[2]]['url'],
    ]);

    // Проверка сохранения.
    $stored = $readProperties(SERVICES_IBLOCK, $elementId);
    $storedText = static fn(string $property): string => (string)($stored[$property]['~VALUE']['TEXT'] ?? '');
    $checks = [
        'hero_text' => $storedText('DOP_TEXT_TITLE') === $page['hero_text'],
        'digital_main' => $storedText('DIGITAL_MAIN_TEXT') === $page['digital_main'],
        'digital_dop' => $storedText('DIGITAL_DOP_TEXT') === $page['digital_dop'],
        'how_title' => $storedText('HOW_TITLE') === $page['how_title'],
        'faq' => strpos($storedText('SERVICE_MAKET_CONTENT'), htmlspecialchars($page['faq'][0][0], ENT_QUOTES, 'UTF-8')) !== false,
        'mockups_cleared' => empty($stored['MOCAP_IMAGES']['VALUE']) && $storedText('MOCAP_TITLE') === '',
        'case_areas' => array_values(array_filter(array_map('intval', (array)($stored['CASE_AREAS']['VALUE'] ?? [])))) === $page['case_areas'],
        'price_cards' => count(array_filter((array)($stored['PRICE_SERVICE_TITLE']['VALUE'] ?? []))) === count($page['price_cards']),
    ];
    $storedElement = CIBlockElement::GetList([], ['IBLOCK_ID' => SERVICES_IBLOCK, 'ID' => $elementId], false, false, ['ID', 'NAME', 'CODE', 'ACTIVE', 'IBLOCK_SECTION_ID'])->Fetch();
    $checks['element'] = $storedElement && $storedElement['NAME'] === $page['name'] && $storedElement['CODE'] === $code
        && $storedElement['ACTIVE'] === 'Y' && (int)$storedElement['IBLOCK_SECTION_ID'] === $sectionId;
    // Шаблоны SEO читаются из таблицы напрямую: кеш InheritedProperty не успевает обновиться в том же процессе.
    $templates = [];
    $templateRows = \Bitrix\Main\Application::getConnection()->query(
        'SELECT CODE, TEMPLATE FROM b_iblock_iproperty WHERE IBLOCK_ID = ' . SERVICES_IBLOCK
        . " AND ENTITY_TYPE = 'E' AND ENTITY_ID = " . (int)$elementId
    );
    while ($templateRow = $templateRows->fetch()) {
        $templates[$templateRow['CODE']] = $templateRow['TEMPLATE'];
    }
    $checks['seo'] = ($templates['ELEMENT_META_TITLE'] ?? '') === $page['seo_title']
        && ($templates['ELEMENT_META_DESCRIPTION'] ?? '') === $page['seo_description'];
    foreach ([FEATURES_IBLOCK => 'features', HOW_IBLOCK => 'how', STAGES_IBLOCK => 'stages', MORE_IBLOCK => 'more'] as $iblockId => $key) {
        $count = (int)CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId, '=PROPERTY_SERVICE' => $elementId], []);
        $checks['count_' . $key] = $count === count($page[$key]);
    }
    $failed = array_keys(array_filter($checks, static fn($ok) => !$ok));
    if ($failed) {
        throw new RuntimeException("Read-back check failed for {$code}: " . implode(', ', $failed));
    }
    $report[] = ($isNew ? 'created' : 'updated') . " #{$elementId} {$service['url']} | {$page['name']}";
    echo end($report) . "\n";
}

if (!$dryRun) {
    foreach ([SERVICES_IBLOCK, FEATURES_IBLOCK, HOW_IBLOCK, STAGES_IBLOCK, MORE_IBLOCK] as $iblockId) {
        CIBlock::clearIblockTagCache($iblockId);
    }
    echo 'PASS: ' . count($report) . ' service pages imported and read back successfully.' . PHP_EOL;
    if ($tempPrice) {
        echo 'TEMP PRICE (' . TEMP_PRICE . ' RUB, replace in admin): ' . implode(', ', $tempPrice) . PHP_EOL;
    }
    if ($offset + count($selectedCodes) < $totalSelected) {
        echo 'NEXT: --offset=' . ($offset + count($selectedCodes)) . ' (' . ($totalSelected - $offset - count($selectedCodes)) . ' pages left)' . PHP_EOL;
    }
} else {
    echo 'DRY RUN: data is valid (' . count($validated) . ' pages).' . PHP_EOL;
}
