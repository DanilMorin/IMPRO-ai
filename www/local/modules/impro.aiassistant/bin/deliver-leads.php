<?php

use Alver\Impro\AiAssistant\ChatLeadStore;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/ChatLeadStore.php';

function notifyTelegram(string $token, string $recipient, string $text): bool
{
    $curl = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['chat_id' => $recipient, 'text' => $text, 'disable_web_page_preview' => 'true']),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
    ]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    return $status === 200 && is_string($response) && (json_decode($response, true)['ok'] ?? false) === true;
}

$token = trim((string) getenv('IMPRO_AI_LEAD_TELEGRAM_TOKEN'));
$group = trim((string) getenv('IMPRO_AI_LEAD_TELEGRAM_GROUP'));
$email = trim((string) getenv('IMPRO_AI_LEAD_FALLBACK_EMAIL'));
$url = trim((string) getenv('IMPRO_AI_LEAD_ADMIN_URL'));
if (!ChatLeadStore::enabled() || !preg_match('~\Ahttps://[a-z0-9.-]+(?::\d+)?/ajax/impro-ai-leads\.php\z~i', $url)
    || !preg_match('/\A\d+:[a-z0-9_-]+\z/i', $token) || !preg_match('/\A-\d+\z/', $group)
    || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    fwrite(STDERR, "Configure the private lead registry, manager URL and Telegram group before running delivery.\n");
    exit(2);
}

try {
    $db = ChatLeadStore::database();
    $due = $db->prepare("SELECT d.lead_id, d.attempts, l.request_type
        FROM chat_lead_delivery d JOIN chat_leads l ON l.id = d.lead_id
        WHERE d.status = 'pending' AND d.available_at <= ? ORDER BY d.available_at, d.lead_id LIMIT 20");
    $claim = $db->prepare("UPDATE chat_lead_delivery SET lease = ?, available_at = ?
        WHERE lead_id = ? AND status = 'pending' AND available_at <= ?");
    $finish = $db->prepare('UPDATE chat_lead_delivery SET lease = NULL, status = ?, available_at = ?, attempts = ?
        WHERE lead_id = ? AND lease = ?');
    $due->execute([time()]);
    foreach ($due->fetchAll(PDO::FETCH_ASSOC) as $lead) {
        $id = (int) $lead['lead_id'];
        $lease = bin2hex(random_bytes(16));
        $claim->execute([$lease, time() + 120, $id, time()]);
        if ($claim->rowCount() !== 1) {
            continue;
        }
        $route = trim((string) getenv('IMPRO_AI_LEAD_TELEGRAM_' . strtoupper($lead['request_type'])));
        $recipient = preg_match('/\A-\d+\z/', $route) ? $route : $group;
        $text = "IMPRO: заявка №{$id} ({$lead['request_type']})\n{$url}?id={$id}";
        $attempt = (int) $lead['attempts'];
        $delays = [60, 300, 1800];
        $status = 'pending';
        $next = time();
        if (notifyTelegram($token, $recipient, $text)) {
            $status = 'telegram';
        } elseif (isset($delays[$attempt])) {
            $next += $delays[$attempt];
        } else {
            $status = $email !== '' && mail($email, 'IMPRO lead #' . $id, $text, 'Content-Type: text/plain; charset=UTF-8')
                ? 'email' : 'failed';
            if ($status === 'failed') {
                fwrite(STDERR, "Delivery failed for lead #{$id}.\n");
            }
        }
        $finish->execute([$status, $next, $attempt + 1, $id, $lease]);
    }
} catch (RuntimeException $error) {
    fwrite(STDERR, "Lead delivery storage unavailable.\n");
    exit(1);
}
