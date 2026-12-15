<?php

use Alver\Impro\AiAssistant\ChatLeadStore;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$checkOnly = array_slice($argv, 1) === ['--check'];
if ($argc !== 1 && !$checkOnly) {
    fwrite(STDERR, "Usage: php deliver-webforms.php [--check]\n");
    exit(2);
}

require_once dirname(__DIR__) . '/src/ChatLeadStore.php';

$formId = filter_var(getenv('IMPRO_AI_LEAD_WEBFORM_ID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$templateId = filter_var(getenv('IMPRO_AI_LEAD_WEBFORM_MAIL_TEMPLATE_ID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$siteId = trim((string) getenv('IMPRO_AI_LEAD_WEBFORM_SITE_ID'));
$fields = [
    'CHAT_ATTEMPT' => 'attempt',
    'CHAT_TYPE' => 'request_type',
    'CHAT_CHANNEL' => 'contact_channel',
    'CHAT_CONTACT' => 'contact_value',
    'CHAT_SUMMARY' => 'summary',
    'CHAT_PAGE' => 'source_page',
];

if (!ChatLeadStore::enabled() || !$formId || !$templateId || !preg_match('/\A[a-z0-9_-]{1,8}\z/i', $siteId)) {
    fwrite(STDERR, "Configure the private lead registry, web form ID, site ID and email template ID.\n");
    exit(2);
}

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 4);
define('SITE_ID', $siteId);
define('NO_AGENT_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('DisableEventsCheck', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (!Loader::includeModule('form') || !CForm::GetDataByID($formId, $form, $questions, $answers, $dropdown, $multiselect)
    || !in_array(SITE_ID, (array) CForm::GetSiteArray($formId), true)) {
    fwrite(STDERR, "Web form is unavailable on the configured Bitrix site.\n");
    exit(2);
}

$answerIds = [];
$inputNames = [];
foreach (array_keys($fields + ['CHAT_MAIL_QUEUED' => null]) as $sid) {
    $answer = $answers[$sid][0] ?? [];
    $type = $sid === 'CHAT_SUMMARY' ? 'textarea' : 'text';
    if (count($answers[$sid] ?? []) !== 1 || ($answer['FIELD_TYPE'] ?? null) !== $type || (int) ($answer['ID'] ?? 0) < 1) {
        fwrite(STDERR, "Expected one active {$type} answer for {$sid}.\n");
        exit(2);
    }
    $answerIds[$sid] = (int) $answer['ID'];
    $inputNames[$sid] = "form_{$type}_{$answerIds[$sid]}";
}

$by = 'id';
$order = 'asc';
$templates = CEventMessage::GetList($by, $order, ['ACTIVE' => 'Y', 'SITE_ID' => SITE_ID, 'EVENT_NAME' => $form['MAIL_EVENT_TYPE']]);
$template = null;
while ($row = $templates->Fetch()) {
    if ((int) $row['ID'] === $templateId) {
        $template = $row;
        break;
    }
}
if (($template['BODY_TYPE'] ?? null) !== 'text' || trim((string) ($template['EMAIL_TO'] ?? '')) === ''
    || !in_array($templateId, array_map('intval', (array) CForm::GetMailTemplateArray($formId)), true)) {
    fwrite(STDERR, "Attach an active plain-text email template with a recipient to the web form and site.\n");
    exit(2);
}

if ($checkOnly) {
    echo "Web form fields and email template are configured.\n";
    exit;
}

function findWebformResult(int $formId, string $attempt): int
{
    $by = 's_id';
    $order = 'asc';
    $filtered = false;
    $results = CFormResult::GetList($formId, $by, $order, ['FIELDS' => [[
        'SID' => 'CHAT_ATTEMPT',
        'FILTER_TYPE' => 'text',
        'VALUE' => $attempt,
        'EXACT_MATCH' => 'Y',
    ]]], $filtered, 'N', 1);
    $result = $results->Fetch();
    return (int) ($result['ID'] ?? 0);
}

function webformMailQueued(int $resultId): bool
{
    $data = CFormResult::GetDataByID($resultId, ['CHAT_MAIL_QUEUED'], $result, $answers);
    return ($data['CHAT_MAIL_QUEUED'][0]['USER_TEXT'] ?? '') === 'Y';
}

$connection = Application::getConnection();
$lock = "impro.ai.webform.{$formId}";
if (!$connection->lock($lock)) {
    exit;
}

$failed = false;
try {
    $db = ChatLeadStore::database();
    $due = $db->prepare('SELECT l.*, w.result_id FROM chat_lead_webform w
        JOIN chat_leads l ON l.id = w.lead_id
        WHERE w.form_id = ? AND w.mail_queued = 0 AND w.available_at <= ?
        ORDER BY w.available_at, w.lead_id LIMIT 20');
    $due->execute([$formId, time()]);
    $rememberResult = $db->prepare('UPDATE chat_lead_webform SET result_id = ? WHERE lead_id = ?');
    $finish = $db->prepare('UPDATE chat_lead_webform SET mail_queued = 1 WHERE lead_id = ?');
    $retry = $db->prepare('UPDATE chat_lead_webform SET available_at = ? WHERE lead_id = ?');

    foreach ($due->fetchAll(PDO::FETCH_ASSOC) as $lead) {
        try {
            $resultId = (int) $lead['result_id'] ?: findWebformResult($formId, $lead['attempt']);
            if ($resultId === 0) {
                $values = [];
                foreach ($fields as $sid => $column) {
                    $values[$inputNames[$sid]] = $lead[$column];
                }
                $values[$inputNames['CHAT_MAIL_QUEUED']] = 'N';
                $resultId = (int) CFormResult::Add($formId, $values, 'N');
                if ($resultId < 1) {
                    throw new RuntimeException('Bitrix web form rejected the result.');
                }
            }
            $rememberResult->execute([$resultId, $lead['id']]);

            if (!webformMailQueued($resultId)) {
                // Queue the native Bitrix email and record its marker in the same database transaction.
                $connection->startTransaction();
                try {
                    if (!CFormResult::Mail($resultId, $templateId)) {
                        throw new RuntimeException('Bitrix web form could not queue email.');
                    }
                    CFormResult::SetField($resultId, 'CHAT_MAIL_QUEUED', [$answerIds['CHAT_MAIL_QUEUED'] => 'Y']);
                    if (!webformMailQueued($resultId)) {
                        throw new RuntimeException('Bitrix web form could not record the email marker.');
                    }
                    $connection->commitTransaction();
                } catch (Throwable $error) {
                    $connection->rollbackTransaction();
                    throw $error;
                }
            }
            $finish->execute([$lead['id']]);
        } catch (Throwable $error) {
            $retry->execute([time() + 300, $lead['id']]);
            fwrite(STDERR, 'Bitrix web form delivery failed for chat lead #' . (int) $lead['id']
                . ' (' . get_class($error) . ").\n");
            $failed = true;
        }
    }
} finally {
    $connection->unlock($lock);
}
exit($failed ? 1 : 0);
