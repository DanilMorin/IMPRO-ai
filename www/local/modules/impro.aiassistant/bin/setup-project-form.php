<?php

use Alver\Impro\AiAssistant\ChatConversation;
use Alver\Impro\AiAssistant\ProjectForm;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 4);
define('SITE_ID', $argv[1] ?? 's1');
define('NO_AGENT_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('DisableEventsCheck', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require_once dirname(__DIR__) . '/src/ProjectForm.php';
require_once dirname(__DIR__) . '/src/ChatConversation.php';

$form = ProjectForm::formId();
$property = CIBlockProperty::GetList([], ['IBLOCK_ID' => $form, 'CODE' => 'CONTACT'])->Fetch();
if (!$property || $property['PROPERTY_TYPE'] !== 'L') {
    throw new RuntimeException('Missing CONTACT list.');
}
foreach (ChatConversation::CHANNELS as $code => $name) {
    $filter = ['PROPERTY_ID' => $property['ID'], 'EXTERNAL_ID' => $code];
    if (!CIBlockPropertyEnum::GetList([], $filter)->Fetch()
        && !CIBlockPropertyEnum::Add(['PROPERTY_ID' => $property['ID'], 'XML_ID' => $code, 'VALUE' => $name])) {
        throw new RuntimeException('Could not add channel ' . $code);
    }
}
if (!CEventType::GetByID(ProjectForm::EVENT, 'ru')->Fetch()) {
    $type = new CEventType();
    if (!$type->Add([
        'LID' => 'ru', 'EVENT_NAME' => ProjectForm::EVENT, 'NAME' => 'Заявка из чата IMPRO',
        'DESCRIPTION' => '#LEAD_EMAIL#, #RESULT_ID#, #CHANNEL#, #CONTACT#, #SUMMARY#, #PAGE#',
    ])) {
        throw new RuntimeException('Could not create chat mail event.');
    }
}
if (!ProjectForm::templateId()) {
    $template = new CEventMessage();
    $fields = [
        'ACTIVE' => 'Y', 'EVENT_NAME' => ProjectForm::EVENT, 'LID' => [SITE_ID],
        'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#', 'EMAIL_TO' => '#LEAD_EMAIL#',
        'SUBJECT' => 'IMPRO — заявка из чата №#RESULT_ID#', 'BODY_TYPE' => 'text',
        'MESSAGE' => "Заявка №#RESULT_ID# из чата IMPRO\n#CHANNEL# — #CONTACT#\n\n#SUMMARY#\n\nСтраница — #PAGE#",
    ];
    if (!$template->Add($fields)) {
        throw new RuntimeException('Could not create chat mail template.');
    }
}
printf("Project form %d, chat mail template %d\n", $form, ProjectForm::templateId());
