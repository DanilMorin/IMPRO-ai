<?php

namespace Alver\Impro\AiAssistant;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use RuntimeException;

final class Assistant
{
    public const MAX_MESSAGE_LENGTH = 600;
    private const CACHE_TTL = 3600;

    public static function isDemo(): bool
    {
        return getenv('IMPRO_AI_MODE') === 'demo';
    }

    public static function canUse(bool $isAdmin): bool
    {
        return self::isDemo() || ($isAdmin && getenv('IMPRO_AI_MODE') === 'live');
    }

    public function reply(string $message, int $userId): array
    {
        if (self::isDemo()) {
            return ['reply' => 'Тестовый ответ. Чат получил ваше сообщение: «' . $message . '».'];
        }

        $apiKey = trim((string) getenv('YANDEX_API_KEY'));
        $folderId = trim((string) getenv('YANDEX_FOLDER_ID'));
        if ($apiKey === '' || $folderId === '') {
            throw new RuntimeException('Yandex AI Studio configuration is incomplete.');
        }

        $contextByTitle = [];
        foreach ((new KnowledgeSearch())->search($message) as $fragment) {
            foreach (explode("\n", $fragment['context']) as $line) {
                $contextByTitle[$fragment['title']][$line] = true;
            }
        }
        $context = [];
        foreach ($contextByTitle as $title => $lines) {
            $context[] = $title . "\n" . implode("\n", array_keys($lines));
        }

        $body = json_encode([
            'model' => 'gpt://' . $folderId . '/deepseek-v4.1-flash',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Ты помощник сайта IMPRO. Отвечай кратко, на языке пользователя. '
                        . 'Если вопрос не связан с услугами компании, предложи задать вопрос по теме. '
                        . 'Используй только факты из справочных фрагментов ниже. '
                        . 'Если нужных фактов нет, задай уточняющий вопрос или предложи обратиться к менеджеру. '
                        . 'Указывай «от» и период оплаты как в источнике. Цену «от 1 ₽» и расходящиеся цены '
                        . 'предлагай уточнить у менеджера. При наличии укажи ссылку из источника. '
                        . 'Не выдумывай условия, контакты, цены и сроки.'
                        . "\n\nСправочные фрагменты IMPRO:\n" . ($context ? implode("\n\n", $context) : 'Совпадений нет.'),
                ],
                ['role' => 'user', 'content' => $message],
            ],
            'max_completion_tokens' => 600,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $cacheId = hash('sha256', $userId . ':' . $body);
        $lockName = 'impro.aiassistant.' . $cacheId;
        $connection = Application::getConnection();
        if (!$connection->lock($lockName, 22)) {
            throw new RuntimeException('An identical IMPRO AI request is still in progress.');
        }

        $cache = Cache::createInstance();
        $cache->noOutput();
        try {
            if (!$cache->startDataCache(self::CACHE_TTL, $cacheId, 'impro.aiassistant', [], 'managed_cache')) {
                return [
                    'reply' => $cache->getVars()['reply'],
                    'cached' => true,
                    'usage' => ['input' => 0, 'output' => 0, 'total' => 0],
                    'totals' => Usage::totals(),
                ];
            }

            $data = $this->request($body, $apiKey, $folderId);
            $usage = Usage::record($data['usage'] ?? null);
            $choice = $data['choices'][0] ?? [];
            $reply = $choice['message']['content'] ?? null;
            if (!is_string($reply) || trim($reply) === '') {
                return [
                    'error' => 'Модель не вернула текст ответа. Попробуйте ещё раз.',
                    'usage' => $usage,
                    'totals' => Usage::totals(),
                ];
            }

            $reply = trim($reply);
            if (($choice['finish_reason'] ?? null) === 'stop') {
                $cache->endDataCache(['reply' => $reply]);
            }

            return ['reply' => $reply, 'usage' => $usage, 'totals' => Usage::totals()];
        } finally {
            $cache->abortDataCache();
            $connection->unlock($lockName);
        }
    }

    private function request(string $body, string $apiKey, string $folderId): array
    {
        $request = curl_init('https://ai.api.cloud.yandex.net/v1/chat/completions');
        curl_setopt_array($request, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Api-Key ' . $apiKey,
                'OpenAI-Project: ' . $folderId,
            ],
        ]);
        $response = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
        $networkError = curl_errno($request);
        curl_close($request);

        if ($response === false || $status !== 200) {
            throw new RuntimeException('Yandex AI Studio request failed (HTTP ' . $status
                . ', cURL ' . $networkError . ').');
        }

        return json_decode($response, true, flags: JSON_THROW_ON_ERROR);
    }
}
