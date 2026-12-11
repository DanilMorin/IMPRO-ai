<?php

namespace Alver\Impro\AiAssistant;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\DB\Connection;
use RuntimeException;

require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/PreparedReply.php';
require_once __DIR__ . '/CommercialInquiry.php';

final class Assistant
{
    public const MAX_MESSAGE_LENGTH = Settings::MAX_MESSAGE_LENGTH;

    public function __construct(private readonly KnowledgeSearch $knowledge = new KnowledgeSearch())
    {
    }

    public static function isDemo(): bool
    {
        return getenv('IMPRO_AI_MODE') === 'demo';
    }

    public static function canUse(): bool
    {
        return self::isDemo() || getenv('IMPRO_AI_MODE') === 'live';
    }

    /**
     * Replays an answer without calling the provider, including a recorded model selection if supplied.
     * @return array<string, mixed>|null
     */
    public function replay(string $message, ?string $previousServiceId, ?string $selection = null): ?array
    {
        $message = $this->maskContacts($message);
        $prepared = $this->prepare($message, $previousServiceId);
        $topic = ['serviceId' => $prepared->serviceId];
        if ($prepared->localReply !== null) {
            return $prepared->localReply + $topic;
        }
        if ($selection === null) {
            return null;
        }
        $answer = $this->selectedReply($selection, $prepared->passages, $this->knowledge, $prepared->catalogFallback);
        return ($answer ?? $this->managerReply($this->knowledge)) + $topic;
    }

    private function prepare(string $message, ?string $previousServiceId): PreparedReply
    {
        $previousTitle = $previousServiceId === null ? null : $this->knowledge->serviceTitle($previousServiceId);
        $previousServiceId = $previousTitle === null ? null : $previousServiceId;
        if (($socialReply = $this->socialReply($message)) !== null) {
            return new PreparedReply($previousServiceId, ['reply' => $socialReply]);
        }

        $inquiry = $this->parseCommercialInquiry($message);
        $exception = $this->resolveCommercialException($inquiry);
        if ($exception !== null) {
            return $exception;
        }
        $quickReply = $this->resolveQuickLocalReply($message, $previousServiceId);
        if ($quickReply !== null) {
            return $quickReply;
        }

        return $this->resolveKnowledgeReply($message, $previousServiceId, $previousTitle, $inquiry);
    }

    private function resolveCommercialException(CommercialInquiry $inquiry): ?PreparedReply
    {
        if (($inquiry->asksPrice || $inquiry->asksDuration)
            && ($subject = $this->aftercareSubject($inquiry->question)) !== null) {
            $reply = $this->managerReply($this->knowledge);
            $terms = match (true) {
                $inquiry->asksPrice && $inquiry->asksDuration => "Стоимость и срок {$subject} согласуем",
                $inquiry->asksPrice => "Стоимость {$subject} согласуем",
                default => "Срок {$subject} согласуем",
            };
            $reply['reply'] = $terms . ' для конкретного проекта. ' . $reply['reply'];
            return new PreparedReply(null, $this->withOtherQuestion($reply, $inquiry->otherQuestion));
        }
        if ($inquiry->asksDuration && $this->isPaymentOrPostLaunchTerm($inquiry->question)) {
            $reply = $this->managerReply($this->knowledge);
            $reply['reply'] = 'Этот срок зависит от условий проекта. ' . $reply['reply'];
            return new PreparedReply(null, $this->withOtherQuestion($reply, $inquiry->otherQuestion));
        }
        return null;
    }

    private function resolveQuickLocalReply(string $message, ?string $previousServiceId): ?PreparedReply
    {
        $knowledge = $this->knowledge;
        $template = $this->generalTemplate($message);
        $reply = $knowledge->contactReply($message) ?? $knowledge->questionTemplate($template);
        if ($reply !== null) {
            $href = $reply['link']['href'] ?? null;
            $serviceId = in_array($template, ['Поддержка', 'Дизайн и разработка'], true)
                && $href !== null && $knowledge->serviceTitle($href) !== null ? $href : $previousServiceId;
            return new PreparedReply($serviceId, $reply);
        }
        if (($question = $knowledge->tildaFormatQuestion($message)) !== null) {
            return new PreparedReply(null, ['reply' => $question]);
        }
        if (($reply = $this->onlineStoreInquiry($message)) !== null) {
            return new PreparedReply(Settings::ONLINE_STORE_ID, $reply);
        }
        if (($reply = $this->chatBotInquiry($message)) !== null) {
            return new PreparedReply(Settings::CHAT_BOTS_ID, $reply);
        }
        return null;
    }

    private function resolveKnowledgeReply(
        string $message,
        ?string $previousServiceId,
        ?string $previousTitle,
        CommercialInquiry $inquiry,
    ): PreparedReply {
        $knowledge = $this->knowledge;
        $hasCommercialIntent = $inquiry->hasIntent();
        $serviceQuestion = $hasCommercialIntent ? $inquiry->question : $message;
        $fragments = $knowledge->search($serviceQuestion);
        $services = $knowledge->serviceTopics($serviceQuestion, $fragments);
        if (count($services) > 1) {
            return new PreparedReply(null, [
                'reply' => 'Уточните, пожалуйста, какая услуга вас интересует: ' . implode(' или ', array_keys($services)) . '?',
            ]);
        }
        if (($reply = $this->websiteCardReply($message, $fragments)) !== null) {
            return new PreparedReply(null, $reply);
        }

        $continued = false;
        $serviceTitle = array_key_first($services);
        $serviceId = $serviceTitle === null ? $previousServiceId : $services[$serviceTitle];
        if ($serviceTitle === null && $previousTitle !== null && $previousServiceId !== null) {
            $followUp = $knowledge->followUpFragments($serviceQuestion, $previousServiceId, $previousTitle, !$hasCommercialIntent);
            if ($followUp !== []) {
                $fragments = $followUp;
                $serviceTitle = $previousTitle;
                $continued = true;
            }
        }

        $reply = $this->scopeReply($message, $serviceTitle, $serviceId)
            ?? ($serviceTitle === null && $this->isWebsiteEstimate($message) ? $knowledge->questionTemplate('Бюджет и сроки сайта') : null);
        if ($reply !== null) {
            return new PreparedReply($serviceId, $reply);
        }
        if ($serviceTitle !== null || $knowledge->hasRelevantMatch($message, $fragments)) {
            if ($hasCommercialIntent) {
                $reply = $this->commercialReply($inquiry, $serviceTitle, $fragments);
                return new PreparedReply($serviceId, $this->withOtherQuestion($reply, $inquiry->otherQuestion));
            }
            if ($continued && $serviceId === Settings::CHAT_BOTS_ID
                && ($reply = $this->extractChatBotLeadsAnswer($message, $fragments)) !== null) {
                return new PreparedReply($serviceId, $reply);
            }
            $passages = $this->passages($fragments);
            if ($passages !== []) {
                return new PreparedReply($serviceId, serviceTitle: $serviceTitle, passages: $passages);
            }
        }

        return new PreparedReply(
            $serviceTitle === null && $hasCommercialIntent ? null : $serviceId,
            serviceTitle: $serviceTitle,
            passages: $this->passages($knowledge->catalogFragments()),
            catalogFallback: true,
        );
    }

    private function aftercareSubject(string $question): ?string
    {
        if (!preg_match(
            '/\b(?:(?<support>поддерж\p{L}*|сопровожд\p{L}*|обслужив\p{L}*)|(?<warranty>гаранти\p{L}*)|время реакции|реагиру\p{L}*)\b/iu',
            $question,
            $aftercare,
            PREG_UNMATCHED_AS_NULL,
        )) {
            return null;
        }
        return match (true) {
            $aftercare['support'] !== null => 'поддержки',
            $aftercare['warranty'] !== null => 'гарантии',
            default => 'реакции на обращение',
        };
    }

    private function isPaymentOrPostLaunchTerm(string $question): bool
    {
        return preg_match(
            '/\b(?:после\s+(?:запуска|сдачи|публикации)|срок\p{L}*\s+(?:оплаты|действия)|на\s+оплату)\b/iu',
            $question,
        ) === 1;
    }

    private function extractChatBotLeadsAnswer(string $message, array $fragments): ?array
    {
        if (!preg_match('/\bзаявки\b/iu', $message)) {
            return null;
        }
        foreach ($fragments as $fragment) {
            if (preg_match('/\*\*Может ли бот принимать заявки\?\*\* ([^\r\n]+)/u', $fragment['context'], $answer)) {
                return [
                    'reply' => $answer[1],
                    'link' => ['label' => 'Карточка услуги', 'href' => Settings::CHAT_BOTS_ID],
                ];
            }
        }
        return null;
    }

    private function generalTemplate(string $message): ?string
    {
        $question = trim($this->cacheQuestion($message), " \t\r\n.,");
        return match (true) {
            (bool) preg_match('/\A(?:с чего начать(?: разработку сайта| работу над проектом)?|как (?:заказать(?: сайт| разработку сайта| дизайн сайта)?|начать(?: работу над проектом)?|обсудить проект|оставить заявку)|хочу (?:оставить заявку|обсудить проект|заказать сайт)|(?:бесплатна ли|есть ли бесплатная) консультация|можно (?:записаться на консультацию|обсудить проект))\z/u', $question) => 'Консультация',
            (bool) preg_match('/\A(?:(?:вы )?работаете(?: ли)? по договору|есть ли договор|заключаете ли вы договор|(?:какая|есть ли|нужна ли) предоплата(?: за разработку)?|как (?:оплатить(?: проект| разработку)?|происходит оплата|вы принимаете оплату)|сколько правок(?: входит(?: в (?:стоимость|дизайн))?| можно внести)?)\z/u', $question) => 'Договор, оплата и правки',
            (bool) preg_match('/\A(?:у (?:нас|меня) (?:уже )?есть (?:готовый )?(?:дизайн|макеты)(?: сайта)?|можно (?:сделать|собрать|сверстать) сайт по (?:нашему|своему|готовому) (?:дизайну|макету))\z/u', $question) => 'Готовые макеты',
            (bool) preg_match('/\A(?:что (?:нужно|понадобится) от нас(?: для сайта)?|кто (?:пишет|подготовит|готовит|делает) тексты(?: и (?:фото|фотографии))?(?: для сайта)?|(?:нужны ли|можно использовать) (?:наши )?тексты(?: и (?:фото|фотографии))?)\z/u', $question) => 'Тексты и фото',
            (bool) preg_match('/\A(?:(?:будет ли )?мобильная версия(?: сайта)?|сайт будет (?:адаптивным|работать на телефоне)|будет ли сайт (?:адаптивным|работать на телефоне)|делаете ли (?:вы )?адаптивные сайты)\z/u', $question) => 'Мобильная версия',
            (bool) preg_match('/\A(?:дизайн(?: сайта)? включает в[её]рстку|входит ли в[её]рстка в дизайн(?: сайта)?|можно заказать дизайн(?: сайта)? отдельно)\z/u', $question) => 'Дизайн и разработка',
            (bool) preg_match('/\A(?:(?:смогу|сможем|можно)(?: ли)? (?:я |мы )?(?:самостоятельно |сам(?:а|и)? )?(?:обновлять|менять|редактировать) (?:контент|тексты|сайт)(?: на сайте| после запуска| без разработчика){0,2}|как обновлять сайт после запуска)\z/u', $question) => 'Самостоятельное обновление',
            (bool) preg_match('/\A(?:есть (?:ли )?(?:техническая )?поддержка(?: сайта| после запуска)?|(?:техническая )?поддержка(?: сайта| после запуска)? есть|(?:вы )?поддерживаете(?: ли)? (?:чужие |готовые )?сайты|можно передать вам сайт,? который делала другая команда)\z/u', $question) => 'Поддержка',
            (bool) preg_match('/\A(?:кто оплачивает (?:домен|хостинг|домен и хостинг)|(?:домен и хостинг|хостинг|домен) входят? в (?:цену|стоимость)(?: сайта| разработки)?|входит ли (?:домен|хостинг|домен и хостинг) в (?:цену|стоимость)(?: сайта| разработки)?)\z/u', $question) => 'Домен и хостинг',
            default => null,
        };
    }

    private function isWebsiteEstimate(string $message): bool
    {
        return (bool) preg_match('/\A(?:сколько стоит(?: (?:создать|сделать|заказать|разработать))? сайт|(?:цена|стоимость|сроки|какой срок|какие сроки) (?:разработки )?сайта|какой бюджет (?:нужен )?на сайт|как (?:долго|быстро) (?:вы )?(?:делаете|сделаете) сайт|сколько(?: (?:по )?времени)? (?:займ[её]т|занимает) (?:разработка|создание) сайта)\z/iu', $this->cacheQuestion($message));
    }

    private function scopeReply(string $message, ?string $service, ?string $serviceId): ?array
    {
        $question = $this->cacheQuestion($message);
        if (preg_match('/\A(?:(?:а|и) )?(?:что (?:сюда )?(?:входит|включено)|какие этапы|этапы разработки)(?:\z| в | разработки )/u', $question) !== 1) {
            return null;
        }

        if ($service !== null && $serviceId !== null && ($scope = $this->knowledge->serviceScope($service)) !== null) {
            return ['reply' => $scope, 'link' => ['label' => 'Карточка услуги', 'href' => $serviceId]];
        }
        if (preg_match('/\A(?:(?:а|и) )?(?:что (?:сюда )?(?:входит|включено)(?: в (?:цену|стоимость|разработку сайта))?|какие этапы(?: разработки сайта)?|этапы разработки(?: сайта)?)\z/u', $question)) {
            return $this->knowledge->questionTemplate('Состав работ');
        }
        return null;
    }

    private function socialReply(string $message): ?string
    {
        $text = mb_strtolower($message, 'UTF-8');
        $text = preg_replace('/\A[\s\p{P}👋🙂😊\x{1F3FB}-\x{1F3FF}\x{FE0F}]+|[\s\p{P}👋🙂😊\x{1F3FB}-\x{1F3FF}\x{FE0F}]+\z/u', '', $text) ?? '';
        $text = preg_replace('/[\s\p{Pd}]+/u', ' ', $text) ?? '';
        if (in_array($text, Settings::GREETINGS, true)) {
            return 'Приветствую! Я ваш помощник IMPRO. Чем могу помочь?';
        }

        [$first, $rest] = array_pad(preg_split('/\s*[,!.?]+\s*/u', $text, 2) ?: [], 2, null);
        if (in_array($text, Settings::SMALL_TALK, true)
            || (in_array($first, Settings::GREETINGS, true) && in_array($rest, Settings::SMALL_TALK, true))) {
            return 'Спасибо, всё хорошо! Чем могу помочь с вашим проектом?';
        }
        return null;
    }

    private function cacheQuestion(string $message): string
    {
        $question = mb_strtolower($message, 'UTF-8');
        $question = trim(preg_replace('/\s+/u', ' ', $question) ?? $question);
        $question = rtrim($question, ' ?!');
        $question = preg_replace('/\A(?:(?:подскажите|скажите)(?:,? пожалуйста)?|пожалуйста), +/u', '', $question) ?? $question;
        $question = preg_replace('/\Aможно ли /u', 'можно ', $question) ?? $question;
        return preg_replace('/\Aу вас есть /u', 'есть ли у вас ', $question) ?? $question;
    }

    private function chatBotInquiry(string $message): ?array
    {
        $question = trim($message, " \t\r\n?!.;");
        $bot = '(?:чат[\h–—-]*)?бот(?:ы|а|ов)?';
        $availability = '(?:есть(?:\h+ли(?:\h+у\h+вас)?)?(?:\h+разработка)?|(?:вы\h+)?(?:делаете|разрабатываете)(?:\h+ли\h+вы)?|разработка)';
        if (!preg_match('/\A(?:а\h+)?(?:' . $availability . '\h+)?' . $bot . '(?:\h+' . $availability . ')?\z/iu', $question)
            || $this->knowledge->serviceTitle(Settings::CHAT_BOTS_ID) === null) {
            return null;
        }

        $answer = ['reply' => 'Да, мы разрабатываем чат-ботов. Для какой задачи вам нужен бот?'];
        $contact = $this->knowledge->contactDetails(true);
        if ($contact !== null) {
            $answer['link'] = ['label' => 'Обсудить проект с менеджером', 'href' => $contact['link']['href']];
        }
        return $answer;
    }

    private function onlineStoreInquiry(string $message): ?array
    {
        $question = trim($this->cacheQuestion($message), " \t\r\n.,;");
        $store = 'интернет[\h\p{Pd}]*магазин(?:а|е|ы|ов)?';
        $action = '(?:(?:вы )?(?:делаете|разрабатываете|созда[её]те|сделаете)(?: ли(?: вы)?)?|есть(?: ли(?: у вас)?)?)';
        $request = '(?:хочу|нужен|нужно|можно|можете)(?: (?:сделать|заказать|создать|разработать))?';
        if (!preg_match('/\A(?:а )?(?:(?:' . $action . '|' . $request
            . '|разработка|создание|расскажите (?:про|об?)) )?' . $store
            . '(?: под ключ)?(?: ' . $action . ')?\z/u', $question)) {
            return null;
        }

        $id = Settings::ONLINE_STORE_ID;
        $title = $this->knowledge->serviceTitle($id);
        if ($title === null) {
            return null;
        }
        $fragment = $this->knowledge->catalogFragments($title)[0] ?? null;
        if (($fragment['service']['url'] ?? null) !== $id) {
            return null;
        }

        $record = $fragment['service'];
        $price = $record['price_rub'] === null
            ? 'Стоимость уточним после обсуждения проекта.'
            : $this->publishedPrice($record);
        $duration = $record['duration'] === null
            ? 'Срок уточним после обсуждения проекта.'
            : 'Срок ' . $record['duration'] . '.';
        return [
            'reply' => $fragment['context'] . "\n\n" . $price . "\n" . $duration,
            'link' => ['label' => 'Карточка услуги', 'href' => $id],
        ];
    }

    private function websiteCardReply(string $message, array $fragments): ?array
    {
        if (!preg_match('/\bсайт\p{L}*\h*[-–—]?\h*визитк\p{L}*\b/iu', $message)) {
            return null;
        }

        foreach ($fragments as $fragment) {
            $url = $fragment['service']['url'] ?? null;
            if ($url === '/services/web/landing/'
                && preg_match('/\*\*Делаете ли вы сайты-визитки\?\*\* ([^\r\n]+)/u', $fragment['context'], $answer)) {
                return ['reply' => $answer[1], 'link' => ['label' => 'Разработка лендинга', 'href' => $url]];
            }
        }
        return null;
    }

    /** @return array<string, mixed> */
    public function reply(string $message, int|string $visitorId, string $ip, ?string $previousServiceId = null): array
    {
        if (self::isDemo()) {
            return ['reply' => 'Получил ваше сообщение: «' . $message . '».'];
        }

        $message = $this->maskContacts($message);
        $prepared = $this->prepare($message, $previousServiceId);
        $topic = ['serviceId' => $prepared->serviceId];
        if ($prepared->localReply !== null) {
            return $prepared->localReply + $topic + [
                'local' => true,
                'usage' => ['input' => 0, 'output' => 0, 'total' => 0],
            ];
        }

        $knowledge = $this->knowledge;
        [$apiKey, $folderId] = $this->providerCredentials();
        [$body, $passages] = $this->modelPayload($message, $prepared, $folderId);

        $cacheId = hash('sha256', json_encode([
            $visitorId, $prepared->serviceId, $this->cacheQuestion($message),
            $prepared->serviceTitle, $prepared->catalogFallback, $passages, $folderId, Settings::MODEL_ID,
            Settings::SYSTEM_PROMPT, Settings::MAX_OUTPUT_TOKENS, Settings::CATALOG_DESCRIPTION_BYTES,
        ], JSON_THROW_ON_ERROR));
        $lockName = 'impro.aiassistant.' . $cacheId;
        $cache = Cache::createInstance();
        $cache->noOutput();
        $connection = Application::getConnection();
        if (!$connection instanceof Connection) {
            throw new RuntimeException('IMPRO AI requires a Bitrix database connection.');
        }
        if (!$connection->lock($lockName, 1)) {
            return ['busy' => true, 'error' => 'Предыдущий запрос ещё обрабатывается. Попробуйте чуть позже.'];
        }

        try {
            if (!$cache->startDataCache(Settings::CACHE_TTL, $cacheId, 'impro.aiassistant', [], 'managed_cache')) {
                $cached = $this->selectedReply($cache->getVars()['reply'] ?? null, $passages, $knowledge, $prepared->catalogFallback);
                return ($cached ?? $this->managerReply($knowledge)) + $topic + [
                    'cached' => true,
                    'usage' => ['input' => 0, 'output' => 0, 'total' => 0],
                ];
            }

            $quota = new RequestQuota();
            $reservation = $quota->reserve($visitorId, $ip, [Usage::class, 'totals'], strlen($body));
            if (!isset($reservation['ticket'])) {
                return [
                    'rateLimited' => true,
                    'retryAfter' => $reservation['retryAfter'],
                    'error' => match ($reservation['reason']) {
                        'budget' => 'Месячного бюджета ИИ пока недостаточно для нового запроса.',
                        'dailyBudget' => 'Дневного бюджета ИИ пока недостаточно для нового запроса.',
                        'busy' => 'Помощник обрабатывает другие запросы. Попробуйте чуть позже.',
                        default => 'Сейчас слишком много запросов. Попробуйте позже.',
                    },
                ];
            }

            $usage = null;
            $providerRequestId = null;
            try {
                $data = $this->request($body, $apiKey, $folderId, $providerRequestId);
                $usage = Usage::fromProvider($data['usage'] ?? null);
            } catch (RuntimeException | \JsonException $error) {
                error_log('[IMPRO AI] ' . $error->getMessage());
                return ['error' => 'Сервис модели не ответил. Попробуйте позже.'];
            } finally {
                $quota->finish($reservation['ticket'], $usage, $providerRequestId);
            }
            Usage::record($usage, $reservation['startedAt']);
            $reply = $this->providerSelection($data);
            $answer = $this->selectedReply($reply, $passages, $knowledge, $prepared->catalogFallback);
            if ($answer !== null) {
                $cache->endDataCache(['reply' => $reply]);
            }

            return ($answer ?? $this->managerReply($knowledge)) + $topic + ['usage' => $usage];
        } finally {
            $cache->abortDataCache();
            $connection->unlock($lockName);
        }
    }

    /**
     * Evaluates one synthetic turn with the live provider and the normal answer pipeline.
     * @return array{answer: array, modelCalled: bool, modelAccepted: bool}
     */
    public function evaluateLiveTurn(string $message, ?string $previousServiceId): array
    {
        $message = $this->maskContacts($message);
        $prepared = $this->prepare($message, $previousServiceId);
        $topic = ['serviceId' => $prepared->serviceId];
        if ($prepared->localReply !== null) {
            return ['answer' => $prepared->localReply + $topic, 'modelCalled' => false, 'modelAccepted' => false];
        }

        [$apiKey, $folderId] = $this->providerCredentials();
        [$body, $passages] = $this->modelPayload($message, $prepared, $folderId);
        $providerRequestId = null;
        $data = $this->request($body, $apiKey, $folderId, $providerRequestId);
        $answer = $this->selectedReply($this->providerSelection($data), $passages, $this->knowledge, $prepared->catalogFallback);
        return [
            'answer' => ($answer ?? $this->managerReply($this->knowledge)) + $topic,
            'modelCalled' => true,
            'modelAccepted' => $answer !== null,
        ];
    }

    private function maskContacts(string $message): string
    {
        $message = preg_replace(
            '/(?<![\p{L}\p{N}._%+\-])[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}\-]+(?:\.[\p{L}\p{N}\-]+)+/u',
            '[скрыт email]',
            $message,
        ) ?? throw new RuntimeException('Could not redact email addresses.');
        return preg_replace(
            '/(?<![\p{L}\p{N}])(?:\+\h*|\()?\d(?:[().\h\p{Pd}]*\d){9,14}(?![\p{L}\p{N}])/u',
            '[скрыт телефон]',
            $message,
        ) ?? throw new RuntimeException('Could not redact phone numbers.');
    }

    /** @return array{string, string} */
    private function providerCredentials(): array
    {
        $apiKey = trim((string) getenv('YANDEX_API_KEY'));
        $folderId = trim((string) getenv('YANDEX_FOLDER_ID'));
        if ($apiKey === '' || $folderId === '') {
            throw new RuntimeException('Yandex AI Studio configuration is incomplete.');
        }
        return [$apiKey, $folderId];
    }

    /** @return array{string, array} JSON body and the exact passage IDs sent with it. */
    private function modelPayload(string $message, PreparedReply $prepared, string $folderId): array
    {
        $modelPassages = array_map(
            static fn(array $passage): array => [
                'title' => $passage['title'],
                'text' => $prepared->catalogFallback && strlen($passage['text']) > Settings::CATALOG_DESCRIPTION_BYTES
                    ? rtrim(mb_strcut($passage['text'], 0, Settings::CATALOG_DESCRIPTION_BYTES, 'UTF-8')) . '…'
                    : $passage['text'],
            ],
            $prepared->passages,
        );
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        do {
            $context = json_encode([
                'question' => $message,
                'topic' => $prepared->serviceTitle,
                'source' => $prepared->catalogFallback ? 'catalog' : 'search',
                'passages' => $modelPassages,
            ], $flags);
            $body = json_encode([
                'model' => 'gpt://' . $folderId . '/' . Settings::MODEL_ID,
                'messages' => [
                    ['role' => 'system', 'content' => Settings::SYSTEM_PROMPT],
                    ['role' => 'user', 'content' => $context],
                ],
                'max_completion_tokens' => Settings::MAX_OUTPUT_TOKENS,
            ], $flags);
            if (strlen($body) <= Settings::MAX_MODEL_REQUEST_BYTES) {
                return [$body, array_intersect_key($prepared->passages, $modelPassages)];
            }
        } while (array_pop($modelPassages) !== null);

        throw new RuntimeException('The model request exceeds its size limit.');
    }

    private function providerSelection(array $data): ?string
    {
        $choice = $data['choices'][0] ?? [];
        $content = $choice['message']['content'] ?? null;
        return ($choice['finish_reason'] ?? null) === 'stop' && is_string($content) ? $content : null;
    }

    private function parseCommercialInquiry(string $message): CommercialInquiry
    {
        [$primaryQuestion, $otherQuestion] = array_pad(preg_split(
            '/\?\s*(?=\S)|[,;]?\s+(?:и|а)\s+(?=(?:можно ли|как|когда|где|кто|зачем|почему|что|будет ли|есть ли|входит ли)\b)/iu',
            $message,
            2,
        ) ?: [$message], 2, null);
        $question = preg_replace(
            '/\A(?:(?:привет|здравствуйте|добрый день|подскажите|скажите|пожалуйста)\b[\s,!.?]+)+/iu',
            '',
            trim($primaryQuestion),
        ) ?? $primaryQuestion;
        $price = (bool) preg_match('/\A(?:(?:а|и|ну|так|что|какая|какие|какой|какова|примерная|минимальная|примерный|минимальный|по)\s+)*(?:стоимост[ьи]|цен[аыуе]|сколько\s+(?:это\s+)?стоит|бюджет|прайс\p{L}*|тариф\p{L}*|период\s+оплаты|price|pricing|cost)\b/iu', $question);
        $duration = (bool) preg_match('/\A(?:(?:а|и|ну|так|что|какой|какие|по)\s+)*(?:срок\p{L}*|как\s+(?:долго|быстро)|время реакции|сколько\s+(?:(?:по\s+)?времени|займ[её]т|занимает)|duration|timeline|how long)\b/iu', $question)
            || ($price && preg_match('/\bи\s+(?:сроки?|сколько\s+времени)\b/iu', $question) === 1);
        $price = $price || ($duration && preg_match('/\bи\s+(?:стоимость|цен[ау]|какая\s+цена|сколько\s+стоит)\b/iu', $question) === 1);
        $link = (bool) preg_match('/\A(?:(?:а|и|можно|дайте|пришлите)\s+)*(?:ссылк\p{L}*|где\s+(?:посмотреть|найти)|link|url)\b/iu', $question);
        return new CommercialInquiry($primaryQuestion, $otherQuestion, $price, $duration, $link);
    }

    private function withOtherQuestion(array $reply, ?string $question): array
    {
        if ($question !== null) {
            $other = $this->knowledge->questionTemplate($this->generalTemplate($question))
                ?? $this->knowledge->contactReply($question);
            if ($other !== null) {
                $reply['reply'] .= "\n\n" . $other['reply'];
                return $reply + array_intersect_key($other, ['link' => true]);
            }
            $contact = $this->managerReply($this->knowledge);
            $reply['reply'] .= "\n\nПо второй части вопроса: " . $contact['reply'];
            return array_replace($reply, array_intersect_key($contact, ['link' => true]));
        }
        return $reply;
    }

    /** @return array{reply: string, link?: array{label: string, href: string}} */
    private function commercialReply(CommercialInquiry $inquiry, ?string $title, array $fragments): array
    {
        $message = $inquiry->question;
        $price = $inquiry->asksPrice;
        $duration = $inquiry->asksDuration;
        $knowledge = $this->knowledge;
        if ($title === null || (($price || $duration) && preg_match('/\b(?:или|сравн\p{L}*|дешевле|дороже)\b/iu', $message))) {
            return ['reply' => 'Уточните, пожалуйста, о какой услуге IMPRO идёт речь?'];
        }

        foreach ($fragments as $fragment) {
            if ($fragment['title'] !== $title || !isset($fragment['service'])) {
                continue;
            }

            $record = $fragment['service'];
            if (!preg_match(Settings::SERVICE_URL, $record['url'])) {
                return $this->managerReply($knowledge);
            }
            if ($price && $record['price_status'] === 'conflict') {
                $contact = $this->managerReply($knowledge);
                if (preg_match('/^\*\*Уточнение цены\.\*\*\h+([^\r\n\[]+)/mu', $fragment['context'], $note)) {
                    $contact['reply'] = $title . ': ' . trim($note[1]) . "\n\n" . $contact['reply'];
                }
                return $contact;
            }

            $facts = [];
            $needsManager = false;
            if ($price) {
                preg_match('/\b(?:в\s+(?:месяц|год|неделю)|ежемесячно|ежегодно|разово|период\s+оплаты)\b/iu', $message, $askedPeriod);
                $period = $record['billing_period'];
                if ($record['price_rub'] === null || preg_match('/\b(?:tilda|тильд\p{L}*)\b/iu', $message)
                    || ($askedPeriod && ($period === null || mb_strtolower($askedPeriod[0]) !== mb_strtolower($period)))) {
                    $needsManager = true;
                } else {
                    $facts[] = $this->publishedPrice($record);
                }
            }
            if ($duration) {
                if ($record['duration'] === null) {
                    $needsManager = true;
                } else {
                    $facts[] = 'Срок ' . $record['duration'] . '.';
                }
            }

            if ($needsManager) {
                $contact = $this->managerReply($knowledge);
                if ($facts !== []) {
                    $contact['reply'] = $title . ': ' . implode(' ', $facts) . "\n\n" . $contact['reply'];
                }
                return $contact;
            }

            return [
                'reply' => ($facts ? $title . ': ' . implode(' ', $facts) : $title),
                'link' => ['label' => 'Карточка услуги', 'href' => $record['url']],
            ];
        }

        return $this->managerReply($knowledge);
    }

    private function publishedPrice(array $record): string
    {
        $period = $record['billing_period'];
        return 'Стоимость ' . ($record['price_from'] ? 'от ' : '')
            . number_format((int) $record['price_rub'], 0, '.', ' ') . ' ₽'
            . ($period !== null ? ' ' . $period : '') . '.';
    }

    /** @return array{reply: string, link: array{label: string, href: string}} */
    private function withCatalogLink(string $text): array
    {
        return [
            'reply' => ($text !== '' ? $text . "\n" : '') . 'Подробнее об услугах —',
            'link' => ['label' => 'на этой странице', 'href' => '/services/'],
        ];
    }

    /**
     * @param list<array{title: string, context: string, service?: array}> $fragments
     * @return array<int, array{title: string, text: string, url: ?string}>
     */
    private function passages(array $fragments): array
    {
        $passages = [];
        $seen = [];
        foreach ($fragments as $fragment) {
            $context = $fragment['context'];
            foreach (explode("\n", $context) as $line) {
                if (str_starts_with($line, '**Уточнение цены.**')
                    || str_starts_with($line, '**Стоимость уточняется')
                    || preg_match('/₽|\bруб(?:лей|ля|\.)|Опубликованный срок/iu', $line)) {
                    continue;
                }

                $text = preg_replace('~\s*\[[^\]\n]+\]\([^)\n]*\)~u', '', $line) ?? '';
                $text = trim(str_replace('**', '', $text), " \t\r\n,-");
                if ($text === '' || isset($seen[$fragment['title']][$text])) {
                    continue;
                }

                $seen[$fragment['title']][$text] = true;
                $passages[count($passages) + 1] = [
                    'title' => $fragment['title'],
                    'text' => $text,
                    'url' => $fragment['service']['url'] ?? null,
                ];
            }
        }

        return $passages;
    }

    /**
     * @param array<int, array{title: string, text: string, url: ?string}> $passages
     * @return array{reply: string, link?: array{label: string, href: string}, serviceId?: string}|null
     */
    private function selectedReply(mixed $reply, array $passages, KnowledgeSearch $knowledge, bool $catalogFallback): ?array
    {
        $selection = is_string($reply) && strlen($reply) <= 1024 ? json_decode($reply) : null;
        if (!$selection instanceof \stdClass) {
            return null;
        }

        $action = $selection->action ?? null;
        $fieldCount = count(get_object_vars($selection));
        if ($fieldCount === 1 && $action === 'manager') {
            return $this->managerReply($knowledge);
        }
        if ($fieldCount === 1 && $action === 'clarify') {
            return ['reply' => 'Уточните, пожалуйста, что вам нужно сделать и какой результат вы хотите получить?'];
        }
        if ($fieldCount === 1 && $action === 'out_of_scope') {
            return ['reply' => 'Я могу помочь с вопросами об услугах IMPRO, например о разработке сайтов, рекламе и поддержке.'];
        }

        $ids = $selection->passages ?? null;
        if ($fieldCount !== 2 || $action !== 'answer' || !is_array($ids) || count($ids) < 1
            || count($ids) > ($catalogFallback ? 1 : 2)) {
            return null;
        }

        $selected = [];
        $urls = [];
        foreach ($ids as $id) {
            if (!is_int($id) || !isset($passages[$id]) || isset($selected[$id])) {
                return null;
            }

            $passage = $passages[$id];
            $selected[$id] = $passage;
            $urls[] = $passage['url'] ?? '';
        }

        if (count(array_unique($urls)) === 1 && preg_match(Settings::SERVICE_URL, $urls[0])) {
            $answer = [
                'reply' => implode("\n\n", array_column($selected, 'text')),
                'link' => ['label' => 'Карточка услуги', 'href' => $urls[0]],
                'serviceId' => $urls[0],
            ];
            if ($catalogFallback) {
                $passage = $passages[$ids[0]];
                $answer['reply'] = 'Ближайшая услуга в каталоге IMPRO — ' . $passage['title'] . ".\n\n" . $passage['text'];
            }
            return $answer;
        }

        return $this->withCatalogLink(implode("\n\n", array_map(
            static fn(array $passage): string => $passage['title'] . ' — ' . $passage['text'],
            $selected,
        )));
    }

    /** @return array{reply: string, link?: array{label: string, href: string}} */
    private function managerReply(KnowledgeSearch $knowledge): array
    {
        return $knowledge->contactDetails(true)
            ?? ['reply' => 'Обсудите этот вопрос с менеджером на странице /contacts/.'];
    }

    /** @return array<array-key, mixed> */
    private function request(string $body, string $apiKey, string $folderId, ?string &$providerRequestId): array
    {
        $request = curl_init(Settings::MODEL_ENDPOINT);
        if ($request === false) {
            throw new RuntimeException('Could not initialize the Yandex AI Studio request.');
        }

        try {
            if (!curl_setopt_array($request, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => Settings::MODEL_CONNECT_TIMEOUT,
                CURLOPT_TIMEOUT => Settings::MODEL_REQUEST_TIMEOUT,
                CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$providerRequestId): int {
                    if (preg_match('/\Ax-request-id:\h*([A-Za-z0-9._:-]{1,128})\h*\r?\n\z/i', $header, $match)) {
                        $providerRequestId = $match[1];
                    }
                    return strlen($header);
                },
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Api-Key ' . $apiKey,
                    'OpenAI-Project: ' . $folderId,
                    'x-data-logging-enabled: false',
                ],
            ])) {
                throw new RuntimeException('Could not configure the Yandex AI Studio request.');
            }
            $response = curl_exec($request);
            $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
            $networkError = curl_errno($request);
        } finally {
            curl_close($request);
        }

        if (!is_string($response) || $status !== 200) {
            throw new RuntimeException('Yandex AI Studio request failed (HTTP ' . $status
                . ', cURL ' . $networkError . ').');
        }

        $data = json_decode($response, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Yandex AI Studio returned an invalid response.');
        }

        return $data;
    }
}
