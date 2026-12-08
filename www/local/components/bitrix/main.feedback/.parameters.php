<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'OK_TEXT' => [
            'NAME' => 'Сообщение после отправки',
            'TYPE' => 'STRING',
            'DEFAULT' => 'Спасибо! Ваш отзыв отправлен.',
            'PARENT' => 'BASE',
        ],
    ],
];
