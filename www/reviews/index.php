<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');
$APPLICATION->SetTitle('Отзывы');
?>
<?php $APPLICATION->IncludeComponent(
    'bitrix:main.feedback',
    'reviews',
    [
        'OK_TEXT' => 'Спасибо! Ваш отзыв отправлен.',
        'CACHE_TYPE' => 'N',
    ]
); ?>
<?php $APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'homepage_reviews',
    [
        'BLOCK_TITLE' => '<span>Истории успеха — </span> <br>несколько отзывов довольных клиентов!',
        'IBLOCK_TYPE' => 'content',
        'IBLOCK_ID' => '7',
        'NEWS_COUNT' => '12',
        'FIELD_CODE' => ['ID', 'CODE', 'NAME', 'SORT', 'PREVIEW_PICTURE', 'PREVIEW_TEXT'],
        'PROPERTY_CODE' => ['CLIENT', 'AUTHOR', 'POST'],
        'CHECK_DATES' => 'Y',
        'SORT_BY1' => 'ACTIVE_FROM',
        'SORT_ORDER1' => 'DESC',
        'SORT_BY2' => 'SORT',
        'SORT_ORDER2' => 'ASC',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '36000000',
        'SET_TITLE' => 'N',
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'N',
    ]
); ?>
<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php'); ?>
