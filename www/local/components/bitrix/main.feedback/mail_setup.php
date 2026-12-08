<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Register the mail event and its template on the first page load.
 * Keeping this here makes the component deployable without an admin import.
 */
function improReviewMailTemplateId(string $siteId): int
{
    $eventName = 'IMPRO_REVIEW_FEEDBACK';
    $eventTypes = CEventType::GetList(['LID' => 'ru', 'EVENT_NAME' => $eventName]);
    if (!$eventTypes->Fetch()) {
        try {
            CEventType::Add([
                'LID' => 'ru',
                'EVENT_NAME' => $eventName,
                'NAME' => 'Новый отзыв с сайта',
                'DESCRIPTION' => implode("\n", [
                    '#AUTHOR# — имя',
                    '#COMPANY# — компания',
                    '#POSITION# — должность',
                    '#PHONE# — телефон',
                    '#REVIEW_TEXT# — текст отзыва',
                    '#PHOTO_NAMES# — количество приложенных фото',
                    '#CONSENT# — согласие на обработку данных',
                    '#EMAIL_TO# — адрес получателя',
                ]),
            ]);
        } catch (\Bitrix\Main\DB\DuplicateEntryException $exception) {
            // A parallel request has already registered this event type.
        }
    }

    $templates = CEventMessage::GetList('id', 'desc', [
        'TYPE_ID' => $eventName,
        'LID' => $siteId,
        'ACTIVE' => 'Y',
    ]);
    while ($template = $templates->Fetch()) {
        if ($template['EMAIL_TO'] === '#EMAIL_TO#') {
            return (int)$template['ID'];
        }
    }

    $mailTemplate = new CEventMessage();
    return (int)$mailTemplate->Add([
        'ACTIVE' => 'Y',
        'EVENT_NAME' => $eventName,
        'LID' => [$siteId],
        'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
        'EMAIL_TO' => '#EMAIL_TO#',
        'SUBJECT' => 'Новый отзыв с сайта #SITE_NAME#',
        'BODY_TYPE' => 'text',
        'MESSAGE' => implode("\n", [
            'Новый отзыв с сайта #SITE_NAME#',
            '',
            'Имя: #AUTHOR#',
            'Компания: #COMPANY#',
            'Должность: #POSITION#',
            'Телефон: #PHONE#',
            'Согласие на обработку данных: #CONSENT#',
            'Фотографии: #PHOTO_NAMES#',
            '',
            'Текст отзыва:',
            '#REVIEW_TEXT#',
            '',
            'Фотографии приложены к письму.',
        ]),
    ]);
}
