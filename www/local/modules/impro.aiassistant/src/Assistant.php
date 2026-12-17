<?php

namespace Alver\Impro\AiAssistant;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\DB\Connection;
use RuntimeException;

require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/PreparedReply.php';
require_once __DIR__ . '/CommercialInquiry.php';
require_once __DIR__ . '/ShortAnswer.php';
require_once __DIR__ . '/ChatInput.php';
require_once __DIR__ . '/ConsultationScenario.php';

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
    public function replay(string $message, ?string $previousServiceId, ?string $selection = null, ?string $pageServiceId = null): ?array
    {
        $message = $this->maskContacts($message);
        $prepared = $this->prepare($message, $previousServiceId, $pageServiceId);
        $topic = ['serviceId' => $prepared->serviceId];
        if ($prepared->localReply !== null) {
            return $prepared->localReply + $topic;
        }
        if ($selection === null) {
            return null;
        }
        $answer = $this->selectedReply($selection, $prepared->passages, $this->knowledge, $prepared);
        return ($answer ?? $this->fallbackReply($prepared)) + $topic;
    }

    private function prepare(string $message, ?string $previousServiceId, ?string $pageServiceId = null): PreparedReply
    {
        $previousTitle = $previousServiceId === null ? null : $this->knowledge->serviceTitle($previousServiceId);
        $previousServiceId = $previousTitle === null ? null : $previousServiceId;
        if ($pageServiceId !== null && ($previousTitle === null || preg_match('/\b(?:это|этой|эту|здесь)\b/iu', $message))
            && preg_match('/\b(?:стоимость|стоит|цена|сроки?|входит|включено|бюджет|долго|быстро|займ[её]т|ссылку)\b/iu', $message)) {
            $pageTitle = $this->knowledge->serviceTitle($pageServiceId);
            if ($pageTitle !== null) {
                $previousTitle = $pageTitle;
                $previousServiceId = $pageServiceId;
            }
        }
        if (($socialReply = $this->socialReply($message)) !== null) {
            return new PreparedReply($previousServiceId, ['reply' => $socialReply]);
        }

        $inquiry = $this->parseCommercialInquiry($message);
        if ($previousTitle !== null && preg_match('/\A(?:а\s+)?(?:
            что\s+(?:он|она|оно|они)\s+(?:умеет|умеют|может|могут)
            |расскажи(?:те)?\s+(?:о\s+н[её]м|о\s+ней|подробнее)
            |какие\s+у\s+(?:него|не[её])\s+возможности
        )\z/ux', $this->cacheQuestion($message))) {
            return new PreparedReply($previousServiceId, $this->serviceOverview($previousTitle, $previousServiceId)
                ?? $this->noDataReply());
        }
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
        if (!$this->isWebsiteEstimate($message) && ($question = $knowledge->websiteFormatQuestion($message)) !== null) {
            return new PreparedReply(null, ['reply' => $question]);
        }
        if (($reply = $this->onlineStoreInquiry($message)) !== null) {
            return new PreparedReply(Settings::ONLINE_STORE_ID, $reply);
        }
        if (($reply = $this->chatBotInquiry($message)) !== null) {
            return new PreparedReply(Settings::CHAT_BOTS_ID, $reply);
        }
        $query = trim($this->cacheQuestion($message), " \t\r\n.,");
        if (preg_match('/\A(?:а )?(?:(?:(?:нам |мне )?нужны )?разделы (?:для )?сайта|структура сайта)\z/u', $query)) {
            return new PreparedReply($previousServiceId, [
                'reply' => 'Подсказать, какие разделы нужны, или помочь добавить их на существующий сайт?',
            ]);
        }
        if (preg_match('/\A(?:а\s)?(?:вы\s)?(?:
            с?делаете\s(?:ли\s)?(?:вы\s)?в[её]рстку(?:\s(?:сайта|страниц|по\sмакету))?
            | в[её]рстку(?:\sсайта)?\sс?делаете
            | верстаете(?:\sли)?(?:\sвы)?(?:\sсайты|\sстраницы)?
            | в[её]рстка(?:\sсайта)?
        )\z/ux', $query)) {
            $reply = $this->knowledge->questionTemplate('Готовые макеты');
            if ($reply !== null) {
                $reply['reply'] = 'Да, верстаем страницы для телефонов и компьютеров. ' . $reply['reply'];
                return new PreparedReply(null, $reply);
            }
        }
        if (($reply = $this->agencyInquiry($query)) !== null) {
            return new PreparedReply($previousServiceId, $reply);
        }
        return null;
    }

    private function agencyInquiry(string $query): ?array
    {
        $query = preg_replace('/\A(?:привет|здравствуйте|добрый день)[,!. ]+/u', '', $query) ?? $query;
        if (preg_match('/\A(?:нужна помощь|(?:вы )?можете(?: мне)? помочь|помогите(?: мне)?|есть вопрос)\z/u', $query)) {
            return $this->clarifyReply();
        }
        if (preg_match('/\Aкто (?:ваш менеджер|основатель (?:агентства|impro))\z/u', $query)) {
            return $this->knowledge->sectionReply(Settings::CONTACT_SECTION, '/contacts/') ?? $this->managerReply($this->knowledge);
        }
        if (preg_match('/\A(?:(?:какие|есть ли)(?: у вас)? гарантии|как (?:вы )?обрабатываете персональные данные|как обрабатываются персональные данные|политика конфиденциальности|условия договора)\z/u', $query)) {
            return $this->managerReply($this->knowledge);
        }
        if (preg_match('/\A(?:(?:я )?хочу (?:получить консультацию|обсудить проект(?: с менеджером)?)|нужна консультация)\z/u', $query)) {
            return $this->knowledge->questionTemplate('Консультация') ?? $this->managerReply($this->knowledge);
        }

        if (preg_match('/\A(?:
            (?:а\s)?(?:ваши\s)?услуги(?:\s(?:impro|агентства|на\sвашем\sсайте))?
            | (?:покажи(?:те)?|дайте\sссылку\sна|где\s(?:можно\s)?(?:найти|посмотреть)|хочу\sпосмотреть)\s
                (?:(?:каталог|список|раздел)\sуслуг|(?:ваши\s)?услуги)(?:\sна\sвашем\sсайте)?
            | (?:каталог|список)\sуслуг(?:\sна\sвашем\sсайте)?
            | (?:(?:мне|нам)\s)?(?:нужен\s)?раздел\sуслуг\sна\sвашем\sсайте
            | какие\s(?:у\sвас\sесть\sуслуги|услуги(?:\sвы)?(?:\s(?:оказываете|предоставляете|предлагаете)|\sу\sвас(?:\sесть)?)?)
        )\z/ux', $query)) {
            return [
                'reply' => 'IMPRO разрабатывает сайты и чат-ботов, занимается дизайном, продвижением, интеграциями и поддержкой сайтов. '
                    . 'Если хотите обсудить проект, оставьте заявку на консультацию.',
                'links' => [
                    ['label' => 'Смотреть все услуги', 'href' => '/services/'],
                    ['label' => 'Оставить заявку', 'href' => '/#project_form'],
                ],
            ];
        }

        // Match the entire request so a specific project question is never replaced by a general fact.
        $section = match (true) {
            (bool) preg_match('/\A(?:чем (?:вы занимаетесь|занимается impro)|(?:как давно|с какого года|сколько лет) (?:вы работаете|работает impro)|сколько сайтов вы (?:сделали|разработали)|(?:вы )?работаете (?:с клиентами )?по всему миру)\z/u', $query) => 'Агентство и контакты',
            (bool) preg_match('/\A(?:(?:какой|какие|дайте|пришлите) )?(?:(?:у вас|ваши|ваш) )?(?:инн|бик|реквизиты)(?: impro| компании)?\z/u', $query) => 'Реквизиты',
            (bool) preg_match('/\A(?:(?:где|как|куда) (?:можно )?оставить отзыв|сколько (?:фото|фотографий) можно приложить к отзыву)\z/u', $query) => 'Отзывы',
            (bool) preg_match('/\A(?:(?:какие у вас|у вас есть|есть ли у вас|покажите|где (?:можно )?посмотреть) )?(?:кейсы|портфолио|примеры (?:ваших )?(?:работ|проектов))\z/u', $query) => 'Кейсы',
            (bool) preg_match('/\Aчто (?:нужно )?указать в (?:заявке|форме заявки)\z/u', $query) => 'Заявка на консультацию',
            default => null,
        };
        return $section === null ? null : ($this->knowledge->sectionReply($section) ?? $this->noDataReply());
    }

    private function resolveKnowledgeReply(
        string $message,
        ?string $previousServiceId,
        ?string $previousTitle,
        CommercialInquiry $inquiry,
    ): PreparedReply {
        $knowledge = $this->knowledge;
        $hasCommercialIntent = $inquiry->hasIntent();
        $serviceQuestion = $hasCommercialIntent || $inquiry->otherQuestion === null ? $inquiry->question : $message;
        $fragments = $knowledge->search($serviceQuestion, !$hasCommercialIntent && !$this->isScopeQuestion($message));
        $services = $knowledge->serviceTopics($serviceQuestion, $fragments);
        if (count($services) > 1) {
            if (count($services) === 2 && $inquiry->otherQuestion === null
                && preg_match('/\b(?:и|или)\b/iu', $message)
                && preg_match('/\A(?:сравни(?:те)?\s+)?(?:цен[аыу]|стоимость|сколько сто[ия]т|сроки?)\b/iu', $message)
                && !preg_match('/\b(?:поддерж\p{L}*|гарант\p{L}*|договор\p{L}*|оплат\p{L}*|после|тильд\p{L}*|tilda)\b/iu', $message)) {
                return $this->comparePublishedTerms($message, $services, $fragments);
            }
            if (count($services) === 2 && !$hasCommercialIntent && !ShortAnswer::protectedTopic($message)
                && preg_match('/\b(?:или|сравн\p{L}*|отлича\p{L}*|разниц\p{L}*|лучше|выбрать)\b/iu', $message)) {
                $comparison = $this->comparisonFromTemplates($services);
                if ($comparison !== null) {
                    return new PreparedReply(null, $comparison);
                }
                $sources = [];
                foreach ($knowledge->catalogFragments() as $card) {
                    if (($services[$card['title']] ?? null) === $card['service']['url']) {
                        $sources[] = $card;
                    }
                }
                $passages = $this->passages($sources);
                if (count($passages) === 2) {
                    return new PreparedReply(null, passages: $passages, compose: true);
                }
            }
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

        if (!$hasCommercialIntent && $inquiry->otherQuestion !== null && $serviceTitle !== null && $serviceId !== null) {
            if (ShortAnswer::protectedTopic($message)) {
                return new PreparedReply($serviceId, $this->managerReply($knowledge));
            }
            return $this->prepareMultipart($message, $serviceId, $serviceTitle, $fragments);
        }

        if (!$hasCommercialIntent && !$continued && !ShortAnswer::protectedTopic($message)
            && ($leadReply = $this->leadInquiry($message, $serviceId, $fragments)) !== null) {
            return $leadReply;
        }

        $reply = $this->scopeReply($serviceQuestion, $serviceTitle, $serviceId)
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
        }

        if ($serviceTitle === null && $hasCommercialIntent) {
            return new PreparedReply(null, ['reply' => 'Уточните, пожалуйста, о какой услуге IMPRO идёт речь?']);
        }

        // General information about the agency is not evidence for a service recommendation.
        if ($serviceTitle === null) {
            $fragments = array_filter($fragments, static fn(array $fragment): bool =>
                preg_match(Settings::SERVICE_URL, $fragment['service']['url'] ?? '') === 1);
        }
        $passages = $this->passages($fragments);
        $semantic = ($fragments[0]['semantic'] ?? false) && !ShortAnswer::protectedTopic($message);
        if (!$passages || (!$semantic && !$knowledge->hasAnswerEvidence($serviceQuestion, $passages))) {
            return new PreparedReply($serviceId, $this->noDataReply());
        }
        if ($serviceTitle !== null) {
            if (!$continued && !ShortAnswer::protectedTopic($message) && $knowledge->isServiceOverview($message, $serviceTitle)) {
                $overview = $this->serviceOverview($serviceTitle, $serviceId);
                if ($overview !== null) {
                    return new PreparedReply($serviceId, $overview);
                }
            }
            return new PreparedReply($serviceId, serviceTitle: $serviceTitle, passages: $passages);
        }

        $catalogStart = count($passages) + 1;
        foreach ($this->passages($knowledge->catalogFragments()) as $candidate) {
            if (!in_array($candidate, $passages, true)) {
                $passages[count($passages) + 1] = $candidate;
            }
        }
        return new PreparedReply(
            $serviceId,
            passages: $passages,
            catalogStart: $catalogStart,
        );
    }

    private function comparisonFromTemplates(array $services): ?array
    {
        $lines = $links = [];
        foreach ($services as $title => $url) {
            $template = $this->knowledge->questionTemplate('Выбор — ' . $title);
            if (($template['link']['href'] ?? null) !== $url) {
                return null;
            }
            $lines[] = $template['reply'];
            $links[] = $template['link'];
        }
        return ['reply' => implode("\n\n", $lines), 'links' => $links];
    }

    private function serviceOverview(string $title, string $serviceId): ?array
    {
        $overview = $this->passages($this->knowledge->catalogFragments($title))[1] ?? null;
        if ($overview === null || $overview['url'] !== $serviceId) {
            return null;
        }
        return [
            'reply' => $overview['text'],
            'link' => ['label' => 'Карточка услуги', 'href' => $serviceId],
        ];
    }

    private function leadInquiry(string $message, ?string $serviceId, array $fragments): ?PreparedReply
    {
        $query = $this->knowledge->canonicalQuery($message);
        if (!preg_match('/\b(?:заяв(?:ок|к[иауы])|лид(?:ы|ов)|клиент(?:ов|ы)|обращени[йя])\b/u', $query)
            || preg_match('/\b(?:не|без|или|гарант\p{L}*)\b/iu', $message)) {
            return null;
        }
        if (preg_match('/\A(?:(?:хочу|хотим|нужно|нужны)\s)?(?:(?:чтобы\sбыло|получать|привлечь|собирать)\s)?
            (?:(?:много|больше|побольше)\s)?(?:заявок|заявки|лидов|лиды|клиентов|клиенты|обращений|обращения)\z/ux', $query)) {
            return new PreparedReply(null, ['reply' => 'У вас уже есть сайт для сбора заявок или нужна новая страница?']);
        }
        if ($serviceId !== '/services/web/landing/' || !preg_match('/\bлендинг\p{L}*\b/u', $query)
            || !preg_match('/\b(?:хочу|хотим|нужен|нужна|нужно|много|больше|сбора|привлечения|собирать|получать|привлекать)\b/u', $query)
            || preg_match('/\b(?:как|почему|куда|кто|где|какие|можно ли|уже есть)\b/iu', $message)) {
            return null;
        }
        foreach ($fragments as $fragment) {
            $record = $fragment['service'] ?? null;
            if (($record['url'] ?? null) === $serviceId && $record['price_rub'] !== null && $record['price_status'] !== 'conflict') {
                return new PreparedReply($serviceId, [
                    'reply' => 'Для сбора заявок подойдёт лендинг. ' . $this->publishedPrice($record)
                        . ' Откуда планируете привлекать клиентов?',
                    'link' => ['label' => $fragment['title'], 'href' => $serviceId],
                ]);
            }
        }
        return null;
    }

    private function comparePublishedTerms(string $message, array $services, array $fragments): PreparedReply
    {
        $price = (bool) preg_match('/\b(?:цен[аыу]|стоимость|стоит|стоят)\b/iu', $message);
        $duration = (bool) preg_match('/\bсрок[иа]?\b/iu', $message);
        $lines = $links = [];
        foreach ($services as $title => $url) {
            // Resolve each record independently, including price conflicts and missing values.
            $inquiry = new CommercialInquiry($message, null, $price, $duration, false);
            $reply = $this->commercialReply($inquiry, $title, $fragments, true);
            if (($reply['link']['href'] ?? null) !== $url) {
                return new PreparedReply(null, $this->managerReply($this->knowledge));
            }
            $lines[] = $reply['reply'];
            $links[] = ['label' => $title, 'href' => $url];
        }
        return new PreparedReply(null, ['reply' => implode("\n", $lines), 'links' => $links]);
    }

    private function prepareMultipart(string $message, string $serviceId, string $title, array $fragments): PreparedReply
    {
        $parts = preg_split(self::QUESTION_BREAK, $message, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($parts) < 2 || count($parts) > 3) {
            return new PreparedReply($serviceId, $this->managerReply($this->knowledge));
        }
        $sources = [];
        foreach ($parts as $part) {
            $candidates = $this->knowledge->followUpFragments($part, $serviceId, $title);
            foreach ($this->passages([...$candidates, ...$fragments]) as $passage) {
                if ($passage['url'] === $serviceId && $this->knowledge->hasAnswerEvidence($part, [$passage])) {
                    if (!in_array($passage, $sources, true)) {
                        $sources[count($sources) + 1] = $passage;
                    }
                    continue 2;
                }
            }
            return new PreparedReply($serviceId, $this->managerReply($this->knowledge));
        }
        return new PreparedReply($serviceId, serviceTitle: $title, passages: $sources, compose: true);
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

    private function isScopeQuestion(string $message): bool
    {
        return preg_match('/\A(?:(?:а|и) )?(?:что (?:сюда )?(?:входит|включено)|какие этапы|этапы разработки)(?:\z| в | разработки )/u', $this->cacheQuestion($message)) === 1;
    }

    private function scopeReply(string $message, ?string $service, ?string $serviceId): ?array
    {
        if (!$this->isScopeQuestion($message)) {
            return null;
        }
        $question = $this->cacheQuestion($message);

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
    public function reply(string $message, int|string $visitorId, string $ip, ?string $previousServiceId = null, ?string $pageServiceId = null): array
    {
        if (ChatInput::hasSecret($message)) {
            return ['reply' => 'Не передавайте пароли и коды в чате. Действующий пароль или ключ лучше заменить.', 'scenarioId' => 'S18'];
        }
        $message = $this->maskContacts($message);
        if (($opening = ConsultationScenario::opening($message)) !== null) {
            return $opening;
        }
        if (($answer = $this->consultationAnswer($message, $previousServiceId ?? $pageServiceId)) !== null) {
            return $answer;
        }
        $prepared = $this->prepare($message, $previousServiceId, $pageServiceId);
        $inquiry = $this->parseCommercialInquiry($message);
        $compares = $prepared->compose || (count($prepared->localReply['links'] ?? []) > 1
            && preg_match('/\b(?:или|сравн\p{L}*|разниц\p{L}*|отлича\p{L}*|лучше)\b/iu', $message));
        $scenario = ConsultationScenario::identify($message)
            ?? ($compares ? 'S03' : ($inquiry->asksPrice ? 'S04' : ($inquiry->asksDuration ? 'S07' : 'S01')));
        $topic = ['serviceId' => $prepared->serviceId, 'scenarioId' => $scenario];
        if ($prepared->localReply !== null) {
            $local = $prepared->localReply;
            if ($scenario === 'S04' && $prepared->serviceId !== null) {
                if (str_contains($local['reply'], '₽')) {
                    $local['reply'] .= ' Итоговая стоимость зависит от задачи.';
                } elseif (!str_contains($local['reply'], '?')) {
                    $local['reply'] = 'Пока не могу назвать стартовую стоимость по этой услуге. ' . $local['reply'];
                }
            }
            return $local + $topic + [
                'local' => true,
                'usage' => ['input' => 0, 'output' => 0, 'total' => 0],
            ];
        }
        if (self::isDemo()) {
            return $this->fallbackReply($prepared) + $topic;
        }

        $knowledge = $this->knowledge;
        [$apiKey, $folderId] = $this->providerCredentials();
        [$body, $passages] = $this->modelPayload($message, $prepared, $folderId);

        $cacheId = hash('sha256', json_encode([
            $visitorId, $prepared->serviceId, $this->cacheQuestion($message),
            $prepared->serviceTitle, $prepared->catalogStart, $passages, $folderId, Settings::MODEL_ID,
            $prepared->compose ? ShortAnswer::PROMPT : Settings::SYSTEM_PROMPT,
            Settings::MAX_OUTPUT_TOKENS, Settings::CATALOG_DESCRIPTION_BYTES,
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
                $cached = $this->selectedReply($cache->getVars()['reply'] ?? null, $passages, $knowledge, $prepared);
                return ($cached ?? $this->fallbackReply($prepared)) + $topic + [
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
                error_log('[IMPRO AI] Provider unavailable (' . get_class($error) . ').');
                return ['error' => 'Сервис модели не ответил. Попробуйте позже.'];
            } finally {
                $quota->finish($reservation['ticket'], $usage, $providerRequestId);
            }
            Usage::record($usage, $reservation['startedAt']);
            $reply = $this->providerSelection($data);
            // An empty or truncated selection uses the same fallback as invalid JSON.
            $answer = $this->selectedReply($reply, $passages, $knowledge, $prepared);
            if ($answer !== null) {
                $cache->endDataCache(['reply' => $reply]);
            }

            return ($answer ?? $this->fallbackReply($prepared)) + $topic + ['usage' => $usage];
        } finally {
            $cache->abortDataCache();
            $connection->unlock($lockName);
        }
    }

    private function consultationAnswer(string $question, ?string $previousServiceId): ?array
    {
        $scenario = ConsultationScenario::identify($question);
        if ($scenario === null && preg_match('/\A(?:вы\s+)?(?:делаете|разрабатываете|создаёте)\s+интернет[\h\p{Pd}]*магазин\p{L}*[?.!]*\z/iu', $question)) {
            $id = Settings::ONLINE_STORE_ID;
            $title = $this->knowledge->serviceTitle($id);
            $overview = $title === null ? null : $this->serviceOverview($title, $id);
            if ($overview !== null) {
                $overview['reply'] .= ' Магазин нужен с нуля или уже есть сайт?';
                return $overview + ['scenarioId' => 'S01', 'serviceId' => $id];
            }
        }
        if ($scenario === 'S09') {
            $cases = $this->knowledge->publicCases($question);
            return [
                'scenarioId' => $scenario,
                'reply' => $cases === [] ? 'Не нашёл опубликованного кейса по этому запросу. Можно посмотреть другие работы IMPRO.'
                    : implode("\n\n", array_column($cases, 'summary')),
                'links' => $cases === [] ? [['label' => 'Все кейсы', 'href' => '/cases/']]
                    : array_map(static fn(string $href): array => ['label' => 'Открыть кейс ' . (array_search($href, array_keys($cases), true) + 1), 'href' => $href], array_keys($cases)),
            ];
        }
        if ($scenario === 'S08') {
            $integration = preg_match('/\b(?:интегр\p{L}*|связ\p{L}*)\b/iu', $question);
            $system = preg_match('/\b(?:битрикс\p{L}*|bitrix\p{L}*|1с|amo\p{L}*|salesforce|hubspot|tilda|тильд\p{L}*)\b/iu', $question);
            $reply = $integration
                ? 'Можем рассмотреть задачу по интеграции. Совместимость и объём работ проверит специалист.'
                    . ($system ? '' : ' С какой системой нужно связать сайт или сервис?')
                : 'Можем рассмотреть изменения существующего сайта. Специалист проверит платформу и объём работ.';
            if (preg_match('/\b(?:позици\p{L}*|трафик\p{L}*)\b/iu', $question)) {
                $reply .= ' Сохранение текущего трафика стоит учесть в требованиях к доработке.';
            }
            if (!$integration && !preg_match('/\b(?:страниц\p{L}*|форм\p{L}*|данн\p{L}*|дизайн\p{L}*)\b/iu', $question)) {
                $reply .= ' Что должно измениться в первую очередь?';
            }
            if ($integration && preg_match('/\bонлайн[- ]запис\p{L}*\b/iu', $question)) {
                $reply = 'Здесь две задачи: сайт для клиентов и интеграция с системой онлайн-записи. ' . $reply;
            }
            return ['scenarioId' => $scenario, 'reply' => $reply];
        }
        if ($scenario === 'S05') {
            $fragments = $this->knowledge->search($question, false);
            $services = $this->knowledge->serviceTopics($question, $fragments);
            $serviceId = count($services) === 1 ? reset($services) : (count($services) === 0 ? $previousServiceId : null);
            $budget = null;
            if (preg_match('/\b(?:бюджет|у нас|есть)\s*(?::|до|—|-|около|составляет)?\s*(\d+(?:[\h]\d{3})*)(?:[\h]*(тыс(?:яч\p{L}*)?\.?))?/iu', $question, $amount)) {
                $budget = (int) preg_replace('/\h/u', '', $amount[1]) * (isset($amount[2]) ? 1000 : 1);
            }
            $reply = 'Понимаю, что бюджет важен. Можно обсудить меньший объём или этапы. Что обязательно сделать на первом этапе?';
            $title = $serviceId === null ? null : $this->knowledge->serviceTitle($serviceId);
            foreach ($title === null ? [] : $this->knowledge->catalogFragments($title) as $card) {
                $record = $card['service'];
                if ($budget !== null && $record['price_rub'] !== null && $record['billing_period'] === null && $record['price_rub'] > $budget
                    && !preg_match('/\b(?:usd|eur|доллар\p{L}*|евро)\b|[\x{20ac}$]/iu', $question)) {
                    $reply = 'Опубликованная стартовая стоимость выше указанного бюджета. Что обязательно сделать на первом этапе?';
                    break;
                }
            }
            return ['scenarioId' => $scenario, 'serviceId' => $serviceId, 'reply' => $reply];
        }
        if ($scenario === 'S02' && preg_match('/\bонлайн[- ]запис\p{L}*\b/iu', $question)) {
            return ['scenarioId' => $scenario, 'reply' => 'Для онлайн-записи важно понять, куда должны поступать записи. Вы уже пользуетесь сервисом записи или выбираете его?'];
        }
        if (preg_match('/\b(?:нуж(?:ен|ны)|хотим|заказать)\b.{0,50}\b(?:сайт\p{L}*|лендинг\p{L}*)\b.{0,30}\bи\s+(?:продвижен\p{L}*|seo)\b/iu', $question)) {
            return ['scenarioId' => 'S03', 'reply' => 'Здесь две задачи: разработка сайта и продвижение. Формат сайта зависит от цели, а план продвижения — от аудитории и каналов. Какой результат должен приносить сайт?', 'link' => ['label' => 'Каталог услуг IMPRO', 'href' => '/services/']];
        }
        return null;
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
        $answer = $this->selectedReply($this->providerSelection($data), $passages, $this->knowledge, $prepared);
        return [
            'answer' => ($answer ?? $this->fallbackReply($prepared)) + $topic,
            'modelCalled' => true,
            'modelAccepted' => $answer !== null,
        ];
    }

    private function maskContacts(string $message): string
    {
        return ChatInput::clean($message);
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
        $modelPassages = [];
        foreach ($prepared->passages as $id => $passage) {
            $fromCatalog = $prepared->catalogStart !== null && $id >= $prepared->catalogStart;
            $modelPassages[$id] = [
                'title' => $passage['title'],
                'text' => $fromCatalog && strlen($passage['text']) > Settings::CATALOG_DESCRIPTION_BYTES
                    ? rtrim(mb_strcut($passage['text'], 0, Settings::CATALOG_DESCRIPTION_BYTES, 'UTF-8')) . '…'
                    : $passage['text'],
            ];
        }
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        do {
            $context = json_encode([
                'question' => $message,
                'topic' => $prepared->serviceTitle,
                'source' => $prepared->catalogStart !== null ? 'hybrid' : 'search',
                'passages' => $modelPassages,
            ], $flags);
            $body = json_encode([
                'model' => 'gpt://' . $folderId . '/' . Settings::MODEL_ID,
                'messages' => [
                    ['role' => 'system', 'content' => $prepared->compose ? ShortAnswer::PROMPT : Settings::SYSTEM_PROMPT],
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

    private const QUESTION_BREAK = '/\?\s*(?=\S)|[,;]?\s+(?:и|а)\s+(?=(?:можно ли|как|когда|где|кто|зачем|почему|что|будет ли|есть ли|входит ли|может ли|умеет ли)\b)/iu';

    private function normalizeFollowUp(string $question): string
    {
        $text = trim($this->cacheQuestion($question), " \t\r\n.,");
        // Keep any named service or qualifier so a new topic can override the previous one.
        $text = preg_replace('/\A(?:(?:а|и|ну|мне|нам|меня|нас|интересует|интересуют|нужн[аоы]|нужен|
            хочу|хотим|узнать|подскажите|подскажи|скажите|скажи|пожалуйста|пришли|пришлите|дайте|можно|
            какая|какова|какой|какие|его|е[её]|их|у\s+него|у\s+не[её])[\s,]+)+/ux', '', $text);
        $text = preg_replace('/\s+(?:у него|у не[её]|на него|на не[её]|на них|пожалуйста)\z/u', '', $text);
        return match (true) {
            (bool) preg_match('/\Aчто (?:входит|включено) в (?:его|е[её]|их) (?:стоимость|цену)\z/u', $text) => 'Что входит?',
            (bool) preg_match('/\A(?:(?:он|она|оно|они|это)\s+)?(?:во\s+)?сколько\s+
                (?:(?:он|она|оно|они|это|мне|нам)\s+)*(?:сто[ия]т|буд(?:ет|ут)\s+стоить|обойд[её]тся)\z/ux', $text) => 'Стоимость',
            (bool) preg_match('/\A(?:цен[ауы]|стоимость|бюджет|по цене|по стоимости)\z/u', $text) => 'Стоимость',
            (bool) preg_match('/\A(?:сроки?|по срокам|сколько времени|как долго)(?: разработки| изготовления| это займет| это займёт)?\z/u', $text) => 'Сроки',
            (bool) preg_match('/\A(?:ссылк[ауи]|где посмотреть)\z/u', $text) => 'Ссылку',
            (bool) preg_match('/\A(?:цен[ауы]|стоимость|сроки?|бюджет|сколько стоит)\b/u', $text) => $text,
            default => $question,
        };
    }

    private function parseCommercialInquiry(string $message): CommercialInquiry
    {
        [$primaryQuestion, $otherQuestion] = array_pad(preg_split(
            self::QUESTION_BREAK,
            $message,
            2,
        ) ?: [$message], 2, null);
        $primaryQuestion = $this->normalizeFollowUp($primaryQuestion);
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
    private function commercialReply(CommercialInquiry $inquiry, ?string $title, array $fragments, bool $comparison = false): array
    {
        $message = $inquiry->question;
        $price = $inquiry->asksPrice;
        $duration = $inquiry->asksDuration;
        $knowledge = $this->knowledge;
        if ($title === null || (!$comparison && ($price || $duration) && preg_match('/\b(?:или|сравн\p{L}*|дешевле|дороже)\b/iu', $message))) {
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
                // Keep the FAQ question for ranking and model selection only.
                $isFaq = preg_match('/^\s*-\s*\*\*[^*]+\?\*\*\s+(.+)$/u', $text, $faq);
                $text = trim(str_replace('**', '', $text), " \t\r\n,-");
                if ($text === '' || isset($seen[$fragment['title']][$text])) {
                    continue;
                }

                $seen[$fragment['title']][$text] = true;
                $passage = [
                    'title' => $fragment['title'],
                    'text' => $text,
                    'url' => $fragment['service']['url'] ?? null,
                ];
                if ($isFaq) {
                    $passage['answer'] = trim(str_replace('**', '', $faq[1]));
                }
                $passages[count($passages) + 1] = $passage;
            }
        }

        return $passages;
    }

    /**
     * @param array<int, array{title: string, text: string, url: ?string}> $passages
     * @return array{reply: string, link?: array{label: string, href: string}, serviceId?: string}|null
     */
    private function selectedReply(mixed $reply, array $passages, KnowledgeSearch $knowledge, PreparedReply $prepared): ?array
    {
        $selection = is_string($reply) && strlen($reply) <= ($prepared->compose ? 4096 : 1024) ? json_decode($reply) : null;
        if (!$selection instanceof \stdClass) {
            return null;
        }

        $action = $selection->action ?? null;
        $fieldCount = count(get_object_vars($selection));
        if ($prepared->compose) {
            if ($action === 'compose' && count($passages) === count($prepared->passages)) {
                return ShortAnswer::validate($selection, $passages);
            }
            if ($prepared->serviceTitle === null) {
                return null;
            }
            if ($action === 'no_data' && $fieldCount === 1) {
                return $this->managerReply($knowledge);
            }
            if (!in_array($action, ['clarify', 'manager'], true)) {
                return null;
            }
        }
        if ($fieldCount === 1 && $action === 'no_data') {
            return $this->noDataReply();
        }
        if ($fieldCount === 1 && $action === 'manager') {
            return $this->managerReply($knowledge);
        }
        if ($fieldCount === 1 && $action === 'clarify') {
            return $this->clarifyReply();
        }
        if ($fieldCount === 1 && $action === 'out_of_scope') {
            return ['reply' => 'Я могу помочь с вопросами об услугах IMPRO, например о разработке сайтов, рекламе и поддержке.',
                'scenarioId' => 'S14', 'offTopic' => true];
        }

        $ids = $selection->passages ?? null;
        if ($fieldCount !== 2 || $action !== 'answer' || !is_array($ids) || count($ids) < 1
            || count($ids) > ($prepared->catalogStart !== null ? 1 : 2)) {
            return null;
        }

        $selected = [];
        $urls = [];
        foreach ($ids as $id) {
            if (!is_int($id) || !isset($passages[$id]) || isset($selected[$id])) {
                return null;
            }

            $passage = $passages[$id];
            $passage['text'] = $passage['answer'] ?? $passage['text'];
            $selected[$id] = $passage;
            $urls[] = $passage['url'] ?? '';
        }

        if (count(array_unique($urls)) === 1 && preg_match(Settings::SERVICE_URL, $urls[0])) {
            $answer = [
                'reply' => implode("\n\n", array_column($selected, 'text')),
                'link' => ['label' => 'Карточка услуги', 'href' => $urls[0]],
                'serviceId' => $urls[0],
            ];
            return $answer;
        }

        return $this->withCatalogLink(implode("\n\n", array_map(
            static fn(array $passage): string => $passage['title'] . ' — ' . $passage['text'],
            $selected,
        )));
    }

    private function fallbackReply(PreparedReply $prepared): array
    {
        if ($prepared->compose && $prepared->serviceTitle === null) {
            return ShortAnswer::compareCards($prepared->passages) ?? $this->managerReply($this->knowledge);
        }
        return $this->managerReply($this->knowledge);
    }

    private function clarifyReply(): array
    {
        return ['reply' => 'Уточните, пожалуйста, что вам нужно сделать и какой результат вы хотите получить?'];
    }

    private function noDataReply(): array
    {
        return ['reply' => 'На этот вопрос у меня пока нет точного ответа. Опишите задачу чуть подробнее — попробую помочь. Вопрос также можно обсудить с менеджером IMPRO.',
            'scenarioId' => 'S13'];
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
