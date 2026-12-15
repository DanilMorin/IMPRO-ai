<?php

namespace Alver\Impro\AiAssistant;

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use RuntimeException;

final class ProjectForm
{
    public const EVENT = 'IMPRO_AI_PROJECT_REQUEST';

    public static function formId(): int
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Bitrix iblock unavailable.');
        }
        $form = \CIBlock::GetList([], [
            'TYPE' => 'forms', 'CODE' => 'project_discuss', 'SITE_ID' => SITE_ID, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!$form) {
            throw new RuntimeException('Project form unavailable.');
        }
        return (int) $form['ID'];
    }

    public static function save(array $draft): void
    {
        $recipient = trim((string) getenv('IMPRO_AI_LEAD_EMAIL'));
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid lead recipient.');
        }
        $formId = self::formId();
        $key = 'impro-chat-' . $draft['id'];
        $connection = Application::getConnection();
        if (!$connection->lock($key, 3)) {
            throw new RuntimeException('Project form busy.');
        }
        try {
            $existing = \CIBlockElement::GetList([], ['IBLOCK_ID' => $formId, '=XML_ID' => $key], false, false, ['ID'])->Fetch();
            if ($existing) {
                return;
            }
            $channel = ChatConversation::CHANNELS[$draft['channel']];
            $choice = \CIBlockPropertyEnum::GetList([], [
                'IBLOCK_ID' => $formId, 'CODE' => 'CONTACT', 'EXTERNAL_ID' => $draft['channel'],
            ])->Fetch();
            if (!$choice || $choice['XML_ID'] !== $draft['channel']) {
                throw new RuntimeException('Missing contact option.');
            }
            $template = self::templateId();
            if (!$template) {
                throw new RuntimeException('Missing chat mail template.');
            }
            $connection->startTransaction();
            try {
                $element = new \CIBlockElement();
                $fields = [
                    'IBLOCK_ID' => $formId,
                    'XML_ID' => $key,
                    'CODE' => $key,
                    'ACTIVE' => 'Y',
                    'NAME' => 'Заявка из чата IMPRO · ' . $channel . ' · ' . date('d.m.Y H:i'),
                    'PROPERTY_VALUES' => [
                        'NAME' => 'Посетитель чата IMPRO',
                        'PHONE' => $draft['channel'] === 'phone' ? $draft['value'] : 'Не указан',
                        'CONTACT' => $choice['ID'],
                        'MESSAGE' => ['VALUE' => [
                            'TYPE' => 'TEXT',
                            'TEXT' => $channel . ' — ' . $draft['value'] . "\n" . $draft['summary'] . "\n" . $draft['page'],
                        ]],
                    ],
                ];
                $id = $element->Add($fields, false, false);
                if (!$id) {
                    throw new RuntimeException('Project form rejected the result.');
                }
                if (!\CEvent::Send(self::EVENT, SITE_ID, [
                    'LEAD_EMAIL' => $recipient,
                    'RESULT_ID' => $id,
                    'CHANNEL' => $channel,
                    'CONTACT' => $draft['value'],
                    'SUMMARY' => $draft['summary'],
                    'PAGE' => $draft['page'],
                ], 'N', $template)) {
                    throw new RuntimeException('Project form or mail queue unavailable.');
                }
                $connection->commitTransaction();
            } catch (\Throwable $error) {
                $connection->rollbackTransaction();
                throw $error;
            }
        } finally {
            $connection->unlock($key);
        }
    }

    public static function templateId(): int
    {
        $by = 'id';
        $order = 'asc';
        $templates = \CEventMessage::GetList($by, $order, [
            'EVENT_NAME' => self::EVENT, 'SITE_ID' => SITE_ID, 'ACTIVE' => 'Y',
        ]);
        while ($row = $templates->Fetch()) {
            if ($row['EVENT_NAME'] === self::EVENT && $row['EMAIL_TO'] === '#LEAD_EMAIL#' && $row['BODY_TYPE'] === 'text') {
                return (int) $row['ID'];
            }
        }
        return 0;
    }
}
