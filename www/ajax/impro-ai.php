<?php

use Alver\Impro\AiAssistant\Assistant;
use Alver\Impro\AiAssistant\ChatConversation;
use Alver\Impro\AiAssistant\RequestQuota;
use Alver\Impro\AiAssistant\Settings;
use Alver\Impro\AiAssistant\Usage;
use Bitrix\Main\DB\ConnectionException;
use Bitrix\Main\DB\SqlException;
use Bitrix\Main\Loader;

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['error' => 'Отправьте сообщение через окно чата.']);
    return;
}

require_once dirname(__DIR__) . '/local/modules/impro.aiassistant/src/Settings.php';

$maxBodySize = Settings::MAX_BODY_SIZE;
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $maxBodySize) {
    http_response_code(413);
    echo json_encode(['error' => 'Запрос слишком большой. Сократите сообщение.']);
    return;
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($contentType !== 'application/x-www-form-urlencoded') {
    http_response_code(415);
    echo json_encode(['error' => 'Отправьте сообщение через окно чата.']);
    return;
}

$body = file_get_contents('php://input', false, null, 0, $maxBodySize + 1);
if ($body === false) {
    http_response_code(400);
    echo json_encode(['error' => 'Не удалось прочитать запрос.']);
    return;
}
if (strlen($body) > $maxBodySize) {
    http_response_code(413);
    echo json_encode(['error' => 'Запрос слишком большой. Сократите сообщение.']);
    return;
}

try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
    global $USER;
    if (!$USER->IsAuthorized() || !$USER->IsAdmin()
        || !Loader::includeModule('impro.aiassistant') || !Assistant::canUse()) {
        http_response_code(403);
        echo json_encode(['error' => 'Чат сейчас недоступен.']);
        return;
    }

    require_once dirname(__DIR__) . '/local/modules/impro.aiassistant/src/RequestQuota.php';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $retryAfter = (new RequestQuota())->admitPublicRequest($ip);
    if ($retryAfter > 0) {
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        echo json_encode(['error' => 'Сейчас слишком много запросов. Попробуйте позже.']);
        return;
    }

    parse_str($body, $form);
    $token = $form['sessid'] ?? '';
    $sessionToken = bitrix_sessid();
    if (!is_string($token) || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        echo json_encode(['error' => 'Сессия истекла. Обновите страницу.']);
        return;
    }

    $visitorId = (int) $USER->GetID();
    if (($_SESSION['IMPRO_AI_CHAT_USER'] ?? null) !== $visitorId) {
        $_SESSION['IMPRO_AI_CHAT_USER'] = $visitorId;
        $_SESSION['IMPRO_AI_CHAT'] = [];
    }
    $_SESSION['IMPRO_AI_CHAT'] ??= [];
    $chat = new ChatConversation($_SESSION['IMPRO_AI_CHAT']);
    $action = $form['action'] ?? 'message';
    if ($action !== 'message') {
        $result = is_string($action) ? $chat->action($action, $form) : ['error' => 'Неизвестное действие.'];
        if (isset($result['error'])) {
            http_response_code(($result['scenarioId'] ?? null) === 'S17' ? 503 : 422);
        }
        echo json_encode($result + $chat->view(), JSON_THROW_ON_ERROR);
        return;
    }
    $message = $form['message'] ?? null;
    $message = is_string($message) ? trim($message) : '';
    if ($message === '' || !mb_check_encoding($message, 'UTF-8')
        || mb_strlen($message, 'UTF-8') > Settings::MAX_MESSAGE_LENGTH) {
        http_response_code(422);
        echo json_encode(['error' => sprintf('Введите сообщение длиной от 1 до %d символов.', Settings::MAX_MESSAGE_LENGTH)]);
        return;
    }

    $pageServiceId = $form['pageServiceId'] ?? null;
    $pageServiceId = is_string($pageServiceId) && strlen($pageServiceId) <= 256 ? $pageServiceId : null;
    $page = $form['page'] ?? '/';
    $page = is_string($page) && preg_match('~\A/(?:[a-z0-9_-]+/){0,8}\z~i', $page) ? $page : '/';
    $result = $chat->respond($message, $pageServiceId, $page, static function (string $text, ?string $service, ?string $pageService) use ($visitorId, $ip): array {
        try {
            return (new Assistant())->reply($text, $visitorId, $ip, $service, $pageService);
        } catch (RuntimeException | ConnectionException | SqlException $error) {
            error_log('[IMPRO AI] Consultation unavailable (' . get_class($error) . ').');
            return ['error' => 'Не удалось ответить.'];
        }
    });
    if (!Assistant::isDemo() && !isset($result['error']) && array_key_exists('usage', $result)) {
        $result['totals'] = Usage::totals();
    } else {
        unset($result['usage'], $result['cached'], $result['local']);
    }
    if (!empty($result['rateLimited'])) {
        http_response_code(429);
        header('Retry-After: ' . $result['retryAfter']);
        unset($result['rateLimited'], $result['retryAfter']);
    } elseif (!empty($result['busy'])) {
        http_response_code(503);
        unset($result['busy']);
    } elseif (isset($result['error'])) {
        http_response_code(!empty($result['leadStorageError']) ? 503 : 502);
    }
    echo json_encode($result + $chat->view(), JSON_THROW_ON_ERROR);
} catch (PDOException | ConnectionException | SqlException $error) {
    error_log('[IMPRO AI] Storage unavailable: ' . get_class($error) . ' (' . $error->getCode() . ')');
    http_response_code(503);
    echo json_encode(['error' => 'Хранилище помощника временно недоступно. Попробуйте позже.']);
} catch (Throwable $error) {
    error_log('[IMPRO AI] ' . get_class($error));
    http_response_code(500);
    echo json_encode(['error' => 'Не удалось получить ответ. Попробуйте ещё раз.']);
}
