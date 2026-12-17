<?php

use Alver\Impro\AiAssistant\Assistant;
use Alver\Impro\AiAssistant\ChatConversation;
use Alver\Impro\AiAssistant\ChatLeadStore;
use Alver\Impro\AiAssistant\KnowledgeSearch;
use Alver\Impro\AiAssistant\ProjectForm;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 4);
$_SERVER['DOCUMENT_ROOT'] = $root;
define('SITE_ID', $argv[1] ?? 's1');
define('NO_AGENT_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('DisableEventsCheck', true);

$errors = 0;
function checkChatInstall(bool $ok, string $label): void
{
    global $errors;
    fprintf(STDOUT, "%s  %s\n", $ok ? 'OK' : 'ОШИБКА', $label);
    if (!$ok) {
        $errors++;
    }
}

fprintf(STDOUT, "PHP CLI %s, SITE_ID=%s\n", PHP_VERSION, SITE_ID);
foreach (['pdo_sqlite', 'mbstring', 'curl'] as $extension) {
    checkChatInstall(extension_loaded($extension), $extension);
}
checkChatInstall(is_file($root . '/vendor/autoload.php'), 'Composer');
if ($errors) {
    exit(1);
}
require $root . '/bitrix/modules/main/include/prolog_before.php';
checkChatInstall(Loader::includeModule('impro.aiassistant'), 'Модуль impro.aiassistant');
if ($errors) {
    exit(1);
}
checkChatInstall(Assistant::canUse(), 'IMPRO_AI_MODE (demo или live)');
if (getenv('IMPRO_AI_MODE') === 'live') {
    foreach (['YANDEX_API_KEY', 'YANDEX_FOLDER_ID'] as $key) {
        checkChatInstall(trim((string) getenv($key)) !== '', $key);
    }
}
checkChatInstall(Application::getConnection()->isTableExists('b_impro_ai_usage'), 'Таблица b_impro_ai_usage');
checkChatInstall(is_writable($root . '/bitrix/php_interface'), 'Каталог индекса и локальных квот доступен для записи');
try {
    $result = (new KnowledgeSearch())->search('техподдержка', false);
    checkChatInstall(($result[0]['service']['url'] ?? '') === '/services/support/tech-support/', 'Индекс TNTSearch и поиск услуги');
} catch (Throwable) {
    checkChatInstall(false, 'Чтение индекса TNTSearch');
}

checkChatInstall(ChatLeadStore::consentVersion() !== '', 'IMPRO_AI_LEAD_CONSENT_VERSION');
checkChatInstall(trim((string) getenv('IMPRO_AI_LEAD_DB')) !== '', 'IMPRO_AI_LEAD_DB');
if (ChatLeadStore::enabled()) {
    try {
        $db = ChatLeadStore::database();
        $db->exec('BEGIN IMMEDIATE');
        $db->exec('ROLLBACK');
        checkChatInstall(true, 'Закрытый реестр SQLite доступен для записи');
    } catch (Throwable) {
        checkChatInstall(false, 'Проверьте путь вне веб-корня, права, open_basedir и pdo_sqlite');
    }
}

$email = trim((string) getenv('IMPRO_AI_LEAD_EMAIL'));
$form = trim((string) getenv('IMPRO_AI_LEAD_WEBFORM_ID'));
if ($email !== '') {
    checkChatInstall(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, 'IMPRO_AI_LEAD_EMAIL');
    require_once dirname(__DIR__) . '/src/ProjectForm.php';
    try {
        $id = ProjectForm::formId();
        foreach (['NAME', 'PHONE', 'CONTACT', 'MESSAGE'] as $code) {
            $property = CIBlockProperty::GetList([], ['IBLOCK_ID' => $id, 'CODE' => $code, 'ACTIVE' => 'Y'])->Fetch();
            checkChatInstall($property && ($code !== 'CONTACT' || $property['PROPERTY_TYPE'] === 'L'), "project_discuss.$code");
        }
        foreach (ChatConversation::CHANNELS as $channel => $label) {
            $option = CIBlockPropertyEnum::GetList([], ['IBLOCK_ID' => $id, 'CODE' => 'CONTACT', 'EXTERNAL_ID' => $channel])->Fetch();
            checkChatInstall(($option['XML_ID'] ?? '') === $channel, "CONTACT.$channel");
        }
        checkChatInstall(ProjectForm::templateId() > 0, 'Почтовый шаблон IMPRO_AI_PROJECT_REQUEST');
    } catch (Throwable) {
        checkChatInstall(false, 'Проверьте модуль iblock, сайт и инфоблок forms/project_discuss');
    }
} elseif ($form === '') {
    echo "Только реестр SQLite. Запись в инфоблок и веб-форму отключена.\n";
}
if ($form !== '') {
    echo "Проверьте отдельную веб-форму командой deliver-webforms.php --check.\n";
}
exit($errors ? 1 : 0);
