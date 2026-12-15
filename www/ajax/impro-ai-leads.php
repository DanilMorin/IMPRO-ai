<?php

use Alver\Impro\AiAssistant\ChatLeadStore;
use Bitrix\Main\Loader;

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
global $USER;
if (!$USER->IsAuthorized() || !$USER->IsAdmin() || !Loader::includeModule('impro.aiassistant') || !ChatLeadStore::enabled()) {
    http_response_code(404);
    return;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$type = $_GET['type'] ?? '';
$type = in_array($type, ['sales', 'support', 'other'], true) ? $type : '';
try {
    $db = ChatLeadStore::database();
    $query = $db->prepare('SELECT l.id, l.created_at, l.request_type, l.contact_channel, l.contact_value, l.summary,
        l.source_page, l.status, l.consent_version, l.consent_at, d.status AS delivery,
        w.form_id, w.result_id, w.mail_queued
        FROM chat_leads l LEFT JOIN chat_lead_delivery d ON d.lead_id = l.id
        LEFT JOIN chat_lead_webform w ON w.lead_id = l.id
        WHERE (? IS NULL OR l.id = ?) AND (? = \'\' OR l.request_type = ?) ORDER BY l.id DESC LIMIT 100');
    $query->execute([$id ?: null, $id ?: null, $type, $type]);
    $leads = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (RuntimeException $error) {
    http_response_code(503);
    echo 'Реестр заявок временно недоступен.';
    return;
}

header('Content-Type: text/html; charset=UTF-8');
$types = ['sales' => 'Продажи', 'support' => 'Поддержка', 'other' => 'Прочее'];
$delivery = ['pending' => 'В очереди', 'telegram' => 'Принято Telegram', 'email' => 'Передано на почту', 'failed' => 'Ошибка доставки'];
?>
<!doctype html>
<html lang="ru">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Заявки из чата IMPRO</title></head>
<body>
<h1>Заявки из чата IMPRO</h1>
<nav aria-label="Тип заявки">
    <a href="/ajax/impro-ai-leads.php">Последние заявки</a>
    <?php foreach ($types as $key => $label): ?>
        <a href="?type=<?= $key ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($leads === []): ?>
    <p>Заявок не найдено.</p>
<?php endif; ?>
<?php foreach ($leads as $lead): ?>
    <article>
        <h2><a href="?id=<?= (int) $lead['id'] ?>">№<?= (int) $lead['id'] ?></a> · <?= $types[$lead['request_type']] ?></h2>
        <p><?= htmlspecialcharsbx(date('d.m.Y H:i T', (int) $lead['created_at'])) ?> · <?= htmlspecialcharsbx($delivery[$lead['delivery']] ?? 'Без уведомления') ?></p>
        <p><?= nl2br(htmlspecialcharsbx($lead['summary'])) ?></p>
        <p><?= htmlspecialcharsbx($lead['contact_channel'] . ' — ' . $lead['contact_value']) ?></p>
        <?php if ($lead['form_id'] !== null): ?>
            <?php if ($lead['result_id'] !== null): ?>
                <p>Веб-форма Битрикса, результат №<?= (int) $lead['result_id'] ?>.
                    <?= $lead['mail_queued'] ? 'Письмо поставлено в очередь Битрикса.' : 'Письмо ожидает постановки в очередь.' ?></p>
            <?php else: ?>
                <p>Ожидает записи в веб-форму Битрикса.</p>
            <?php endif; ?>
        <?php endif; ?>
        <p>Страница — <?= htmlspecialcharsbx($lead['source_page']) ?>.
            Версия согласия — <?= htmlspecialcharsbx($lead['consent_version']) ?>,
            <?= htmlspecialcharsbx(date('d.m.Y H:i T', (int) $lead['consent_at'])) ?>.</p>
    </article>
<?php endforeach; ?>
</body>
</html>
