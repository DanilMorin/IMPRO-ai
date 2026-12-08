<?php

use Alver\Impro\AiAssistant\Assistant;
use Bitrix\Main\Loader;

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['error' => 'Отправьте сообщение через окно чата.']);
    return;
}

if (!Loader::includeModule('impro.aiassistant') || !Assistant::canUse($USER->IsAdmin())) {
    http_response_code(403);
    echo json_encode(['error' => 'Чат сейчас недоступен.']);
    return;
}

$token = $_POST['sessid'] ?? '';
if (!is_string($token) || !hash_equals(bitrix_sessid(), $token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Сессия истекла. Обновите страницу.']);
    return;
}

$message = $_POST['message'] ?? null;
$message = is_string($message) ? trim($message) : '';
if ($message === '' || !mb_check_encoding($message, 'UTF-8')
    || mb_strlen($message, 'UTF-8') > Assistant::MAX_MESSAGE_LENGTH) {
    http_response_code(422);
    echo json_encode(['error' => 'Введите сообщение длиной от 1 до 600 символов.']);
    return;
}

try {
    $result = (new Assistant())->reply($message, (int) $USER->GetID());
    if (isset($result['error'])) {
        http_response_code(502);
    }
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('[IMPRO AI] ' . ($error instanceof RuntimeException
        ? $error->getMessage()
        : get_class($error)));
    http_response_code(502);
    echo json_encode(['error' => 'Не удалось получить ответ. Попробуйте ещё раз.']);
}
