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
    $_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/blog/.blog_article_setup.php';
    define('NO_KEEP_STATISTIC', true);
    define('NOT_CHECK_PERMISSIONS', false);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
}

if (!\Bitrix\Main\Loader::includeModule('iblock')) {
    throw new RuntimeException('The iblock module is unavailable.');
}

$iblock = CIBlock::GetList([], ['ID' => 6, 'CODE' => 'blog'])->Fetch();
if (!$iblock) {
    throw new RuntimeException('Blog iblock #6 was not found.');
}

$properties = [
    [
        'CODE' => 'BLOG_BLOCKS', 'NAME' => 'Блоки статьи', 'PROPERTY_TYPE' => 'S',
        'USER_TYPE' => 'HTML', 'MULTIPLE' => 'Y', 'WITH_DESCRIPTION' => 'Y',
        'DEFAULT_VALUE' => ['TYPE' => 'HTML', 'TEXT' => ''],
        'HINT' => 'Блоки в порядке вывода. Описание значения — метка слева. Заголовок H2 и содержимое — в редакторе. Пустые блоки скрываются. Примеры оформления: blog_instruction.md.',
    ],
    [
        'CODE' => 'BLOG_AUTHOR_NAME', 'NAME' => 'Автор: имя', 'PROPERTY_TYPE' => 'S',
        'HINT' => 'Если имя не заполнено, блок автора скрыт.',
    ],
    ['CODE' => 'BLOG_AUTHOR_ROLE', 'NAME' => 'Автор: должность', 'PROPERTY_TYPE' => 'S'],
    [
        'CODE' => 'BLOG_AUTHOR_PHOTO', 'NAME' => 'Автор: фотография', 'PROPERTY_TYPE' => 'F',
        'FILE_TYPE' => 'jpg,jpeg,png,webp',
    ],
];

foreach ($properties as $index => $fields) {
    $fields += ['IBLOCK_ID' => 6, 'ACTIVE' => 'Y', 'SORT' => 200 + $index * 10, 'MULTIPLE' => 'N', 'WITH_DESCRIPTION' => 'N'];
    $existing = CIBlockProperty::GetList([], ['IBLOCK_ID' => 6, 'CODE' => $fields['CODE']])->Fetch();
    if ($existing) {
        foreach (['PROPERTY_TYPE', 'USER_TYPE', 'MULTIPLE', 'WITH_DESCRIPTION'] as $setting) {
            $default = in_array($setting, ['MULTIPLE', 'WITH_DESCRIPTION'], true) ? 'N' : '';
            $actual = (string)($existing[$setting] ?? '');
            $expected = (string)($fields[$setting] ?? '');
            if (($actual ?: $default) !== ($expected ?: $default)) {
                throw new RuntimeException($fields['CODE'] . ': incompatible ' . $setting);
            }
        }
        echo $fields['CODE'] . " already exists.\n";
        continue;
    }

    $property = new CIBlockProperty();
    $id = $property->Add($fields);
    if (!$id) {
        throw new RuntimeException($property->LAST_ERROR ?: 'Unable to create ' . $fields['CODE']);
    }
    echo 'Created ' . $fields['CODE'] . ' #' . $id . ".\n";
}
