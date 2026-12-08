<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'homepage_reviews',
    [
        'IBLOCK_TYPE' => 'content',
        'IBLOCK_ID' => 7,
        'NEWS_COUNT' => 12,
        'SORT_BY1' => 'ACTIVE_FROM',
        'SORT_ORDER1' => 'DESC',
        'SORT_BY2' => 'SORT',
        'SORT_ORDER2' => 'ASC',
        'FIELD_CODE' => ['ID', 'CODE', 'NAME', 'SORT', 'PREVIEW_PICTURE', 'PREVIEW_TEXT'],
        'PROPERTY_CODE' => ['CLIENT', 'AUTHOR', 'POST'],
        'BLOCK_TITLE' => '<span>Истории успеха — </span><br>несколько отзывов довольных клиентов!',
        'CHECK_DATES' => 'Y',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '36000000',
        'CACHE_GROUPS' => 'Y',
        'SET_TITLE' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'N',
    ],
    false
);
