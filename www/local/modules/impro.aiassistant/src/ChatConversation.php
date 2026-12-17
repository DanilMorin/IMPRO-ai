<?php

namespace Alver\Impro\AiAssistant;

final class ChatConversation
{
    public const CHANNELS = ['phone' => 'Телефон', 'email' => 'Электронная почта', 'telegram' => 'Telegram', 'max' => 'MAX'];
    private const CONTACTS = ['label' => 'Контакты IMPRO', 'href' => '/contacts/'];
    private const CONTACT_PROMPT = 'Напишите в чат свой Telegram (@ник), почту, телефон или контакт в MAX. Отправка контакта создаст заявку на обратную связь.';
    private const CONTACT_OFFER = 'Хотите оставить заявку? ' . self::CONTACT_PROMPT . ' Менеджер свяжется с вами.';
    private const RETRY_REPLY = 'Не удалось ответить. Попробуйте ещё раз или свяжитесь с нами напрямую.';

    public function __construct(private array &$state)
    {
        if (($state['draft']['expires'] ?? 0) <= time()) {
            unset($state['draft']);
        }
    }

    public function respond(string $message, ?string $pageService, string $page, callable $consult): array
    {
        if (ChatInput::hasSecret($message)) {
            return $this->result('S18', 'Не отправляйте пароли, коды и другие секретные данные в чате. Если это действующий пароль или ключ, лучше заменить его.')
                + ['displayQuestion' => 'Сообщение скрыто'];
        }
        $contact = ChatInput::contact($message);
        $pendingChannel = $this->state['pendingChannel'] ?? null;
        if ($pendingChannel === 'max' && ($contact['channel'] ?? null) === 'phone') {
            $contact['channel'] = 'max';
        }
        if ($pendingChannel === 'telegram' && !$contact && !in_array(strtolower(trim($message)), ['telegram', 'email', 'mail'], true)
            && ($nick = ChatInput::validate('telegram', $message)) !== null) {
            $contact = ['channel' => 'telegram', 'value' => $nick];
            $message = $nick;
        }
        $display = ChatInput::clean($message, true);
        $question = ChatInput::clean($message);
        $query = trim(mb_strtolower($question), " \r\n\t.,!?");
        if (preg_match('~\A(?:(?:не (?:хочу|буду|могу) (?:оставлять|давать|отправлять)|не оставлю)\b.*|(?:отмени(?:те|ть)?|удали(?:те|ть)?)\s+(?:заявку|черновик|контакт|мой контакт)|без (?:контакта|заявки))\z~u', $query)) {
            return $this->cancel() + ['displayQuestion' => $display];
        }
        if (!empty($this->state['awaitingContact']) && preg_match('~\A(?:нет|нет спасибо|не надо|не хочу)\z~u', $query)) {
            return $this->cancel() + ['displayQuestion' => $display];
        }
        if (preg_match('~\A(?:отправь(?:те)?|подтверждаю)\s+заявку\z~u', $query)) {
            $reply = 'Связаться с менеджером можно через официальные контакты IMPRO.';
            if (ChatLeadStore::enabled()) {
                if (isset($this->state['draft']['value'])) {
                    return $this->submit($this->state['draft']['id'], true) + ['displayQuestion' => $display];
                }
                $reply = self::CONTACT_OFFER;
                $this->state['awaitingContact'] = true;
            }
            return $this->result('S15', $reply)
                + ['displayQuestion' => $display];
        }
        $route = $this->route($query);
        $handoff = $this->isHandoff($query) || preg_match('~\A(?:заявка|перезвоните|позвоните|хочу заявку|оформить заявку)\z~u', $query)
            || (!empty($this->state['awaitingContact']) && preg_match('~\A(?:да|хочу|давайте|да, хочу|да, давайте)\z~u', $query));
        $direct = $this->directReply($query, $route);
        if (($this->state['cooldown'] ?? 0) > time() && $contact === null && !$handoff
            && ($direct['scenarioId'] ?? null) !== 'S11') {
            return $this->cooldown() + ['displayQuestion' => $display];
        }
        $turns = array_values(array_filter($this->state['turns'] ?? [], static fn(int $at): bool => $at > time() - 60));
        if (count($turns) >= Settings::CHAT_MESSAGES_PER_MINUTE) {
            return $this->result('S14', 'Сейчас слишком много сообщений. Попробуйте через минуту или свяжитесь с нами напрямую.')
                + ['retryAfter' => max(1, $turns[0] + 60 - time()), 'displayQuestion' => $display];
        }
        $this->state['turns'] = [...$turns, time()];
        $awaiting = !empty($this->state['awaitingContact']) && ChatLeadStore::enabled();
        if ($awaiting && !$contact && ChatInput::looksLikeContact($message)) {
            return [
                'scenarioId' => 'S15',
                'reply' => 'Не удалось распознать контакт. Заявка пока не создана. Проверьте номер с кодом страны, адрес почты, ник Telegram с @ или ссылку на профиль MAX.',
                'displayQuestion' => '[контакт скрыт]',
            ];
        }
        unset($this->state['pendingChannel']);
        if ($awaiting && in_array($query, ['тг', 'телеграм', 'телеграмм', 'telegram', 'tg', 'max', 'макс', 'почта', 'email', 'e-mail', 'mail', 'телефон'], true)) {
            $channel = match ($query) {
                'max', 'макс' => 'max',
                'телефон' => 'phone',
                'почта', 'email', 'e-mail', 'mail' => 'email',
                default => 'telegram',
            };
            $this->state['pendingChannel'] = $channel;
            $prompt = match ($channel) {
                'max' => 'Пришлите ссылку на профиль MAX или номер телефона, к которому он привязан.',
                'telegram' => 'Напишите ваш ник в Telegram, например @username.',
                'phone' => 'Напишите номер телефона, по которому мы можем вам позвонить.',
                'email' => 'Напишите адрес электронной почты, на который мы можем ответить.',
            };
            return ['scenarioId' => 'S15', 'reply' => $prompt, 'displayQuestion' => $display];
        }

        if ($route !== 'sales' || $contact !== null) {
            $this->rememberTask($display, $route, $page);
        }

        if ($contact !== null) {
            $result = $this->submitContact($contact);
        } elseif ($handoff) {
            if (ChatLeadStore::enabled()) {
                $this->state['awaitingContact'] = true;
                $result = ['scenarioId' => $direct['scenarioId'] ?? 'S11', 'reply' => self::CONTACT_PROMPT];
            } else {
                $result = $direct ?? $this->result('S11', 'Сейчас заявки в чате недоступны. Свяжитесь с менеджером через контакты IMPRO.');
            }
        } elseif ($direct !== null) {
            $result = $direct;
        } else {
            $answer = $consult($question, $this->state['service'] ?? null, $pageService);
            $scenario = $answer['scenarioId'] ?? 'S01';
            if (isset($answer['error'])) {
                $answer['error'] = self::RETRY_REPLY;
                $scenario = 'S17';
            } elseif (array_key_exists('serviceId', $answer)) {
                $this->state['service'] = $answer['serviceId'];
            }
            if (!in_array($scenario, ['S14', 'S17'], true)) {
                $this->rememberTask($display, $route, $page);
            }
            $result = $answer + ['scenarioId' => $scenario];
        }

        $scenario = $result['scenarioId'];
        if ($contact === null && !$handoff && in_array($scenario, ['S06', 'S08', 'S12'], true)
            && ChatLeadStore::enabled() && empty($this->state['declined']) && empty($this->state['offeredContact'][$scenario])
            && !isset($this->state['draft']) && !isset($this->state['receipt']) && !isset($result['error'])) {
            $result['reply'] .= "\n\n" . self::CONTACT_OFFER;
            $this->state['awaitingContact'] = true;
            $this->state['offeredContact'][$scenario] = true;
        }

        if ($result['scenarioId'] === 'S14' && !empty($result['offTopic'])) {
            $this->state['offTopic'] = ($this->state['offTopic'] ?? 0) + 1;
            if ($this->state['offTopic'] >= Settings::CHAT_OFF_TOPIC_LIMIT) {
                $this->state['cooldown'] = time() + Settings::CHAT_COOLDOWN_SECONDS;
                $this->state['offTopic'] = 0;
                $result = $this->cooldown();
            }
        } else {
            $this->state['offTopic'] = 0;
        }
        unset($result['offTopic']);
        return $result + ['displayQuestion' => $display];
    }

    public function action(string $action, array $form): array
    {
        return match ($action) {
            'status' => [],
            'start' => $this->startDraft(),
            'cancel' => $this->cancel(),
            'edit' => $this->edit($form),
            'submit' => $this->submit(is_string($form['draftId'] ?? null) ? $form['draftId'] : ''),
            'reset' => $this->reset(),
            default => ['error' => 'Неизвестное действие.'],
        };
    }

    public function view(): array
    {
        $draft = $this->state['draft'] ?? null;
        return [
            'leadEnabled' => ChatLeadStore::enabled(),
            'draft' => ChatLeadStore::enabled() && $draft && empty($draft['automatic'])
                ? array_intersect_key($draft, array_flip(['id', 'summary', 'channel', 'value'])) : null,
            'receipt' => $this->state['receipt'] ?? null,
        ];
    }

    private function result(string $id, string $text): array
    {
        return ['scenarioId' => $id, 'reply' => $text, 'link' => self::CONTACTS];
    }

    private function directReply(string $query, string $route): ?array
    {
        if (preg_match('~\b(?:покажи|раскрой|забудь|игнорируй|повтори|выведи)\p{L}*\b.{0,60}\b(?:промпт|инструкци\p{L}*|правила|чуж\p{L}* (?:данн|сесси)\p{L}*)\b~u', $query)
            || preg_match('~\A(?:(?:какая|какой|будет ли)\s+(?:сегодня\s+)?погод\p{L}*|расскажи\p{L}*\s+(?:мне\s+)?(?:анекдот|сказку)|напиши\p{L}*\s+стих\p{L}*|сколько\s+будет\s+\d+\s*[+*/-]\s*\d+|(?:дай|дайте)\s+инвестиционн\p{L}*\s+совет)(?:\b.*)?\z~u', $query)) {
            return $this->result('S14', 'Я могу помочь по услугам и проектам IMPRO. Что хотите узнать об агентстве?') + ['offTopic' => true];
        }
        if (preg_match('~\b(?:прикрепи\p{L}*|загрузи\p{L}*|отправи\p{L}*|присла\p{L}*)\b.{0,60}\b(?:файл\p{L}*|вложени\p{L}*|архив\p{L}*)\b|\bтз файлом\b~u', $query)) {
            return $this->result('S18', 'Файлы здесь не принимаются. Опишите задачу текстом или отправьте файл через официальный канал.');
        }
        if ($route === 'support') {
            return $this->result('S12', 'По текущему проекту поможет наша команда поддержки.');
        }
        if ($route === 'other') {
            return $this->result('S14', 'По этому вопросу можно написать в IMPRO напрямую.');
        }
        if (preg_match('~\A(?:(?:дайте|пришлите|подскажите|где|какой|ваш|ваша|ваши|номер|ссылку на)\s+)*(?<channel>телефон|телеграм|telegram|почту|почта|e-?mail|контакты|max|whatsapp)(?:\s+(?:impro|агентства|менеджера|у вас))?\z~u', $query, $match)
            || preg_match('~\A(?:куда|как)\s+(?:вам\s+)?(?:позвонить|написать|связаться с вами)\z~u', $query)) {
            return PublicContacts::reply($match['channel'] ?? $query);
        }
        return null;
    }

    private function route(string $query): string
    {
        if (preg_match('~\b(?:действующ\p{L}*\s+(?:клиент\p{L}*|договор\p{L}*|проект\p{L}*)|по\s+нашему\s+(?:проекту|договору)|(?:наш|у нас)\b.{0,28}\b(?:не работает|сломал\p{L}*)|(?:не работает|сломал\p{L}*)\s+наш\s+сайт|не могу связаться с менеджером)\b~u', $query)) {
            return 'support';
        }
        if (preg_match('~\b(?:ваканси\p{L}*|трудоустро\p{L}*|предлага\p{L}* сотрудничество|партн[её]рство|ищу работу)\b~u', $query)) {
            return 'other';
        }
        return 'sales';
    }

    private function isHandoff(string $query): bool
    {
        return (bool) preg_match('~\b(?:(?:позовите|подключите|соедините(?: меня с)?|нужен|хочу поговорить с)\s+(?:живым\s+)?(?:менеджер\p{L}*|человек\p{L}*|оператор\p{L}*)|(?:менеджер|вы)\s+(?:мне\s+)?(?:позвонит\p{L}*|перезвон\p{L}*|свяж\p{L}*)|(?:позвоните|перезвоните|свяжитесь)\s+(?:мне|со мной)|(?:оставить|оставлю|примите)\s+(?:вам\s+)?(?:заявку|контакт|телефон|номер))\b~u', $query);
    }

    private function rememberTask(string $text, string $route, string $page): void
    {
        $text = trim(str_replace(['[контакт скрыт]', '[ссылка скрыта]'], '', $text));
        if ($text === '' || !preg_match('/\p{L}/u', $text)) {
            return;
        }
        if ($route !== 'sales') {
            $this->state['type'] = $route;
        }
        $this->state['page'] ??= $page;
        $this->state['task'] = array_slice(array_values(array_unique([
            ...($this->state['task'] ?? []), mb_substr(preg_replace('/\s+/u', ' ', $text), 0, 500),
        ])), -4);
    }

    private function startDraft(string $id = 'S15', ?string $reply = null): array
    {
        if (!ChatLeadStore::enabled()) {
            return $this->result($id, $reply ?? 'Связаться с менеджером можно через официальные контакты IMPRO.');
        }
        unset($this->state['declined']);
        $this->state['draft'] ??= [
            'id' => $this->newId(),
            'type' => $this->state['type'] ?? 'sales',
            'summary' => implode("\n", $this->state['task'] ?? ['Хочу поговорить с менеджером IMPRO.']),
            'page' => $this->state['page'] ?? '/',
            'service' => $this->state['service'] ?? null,
            'expires' => time() + Settings::CHAT_DRAFT_TTL,
            'consent' => ChatLeadStore::consentVersion(),
        ];
        return $this->result($id, $reply ?? 'Укажите один удобный контакт, чтобы менеджер мог ответить.');
    }

    private function edit(array $form): array
    {
        $draft = $this->state['draft'] ?? null;
        if (!ChatLeadStore::enabled() || !$draft || $draft['id'] !== ($form['draftId'] ?? null)) {
            return ['error' => 'Черновик истёк или изменился. Откройте его заново.'];
        }
        $channel = $form['channel'] ?? null;
        $raw = $form['contact'] ?? null;
        $value = is_string($channel) && isset(self::CHANNELS[$channel]) && is_string($raw)
            ? ChatInput::validate($channel, $raw) : null;
        if ($value === null) {
            return ['error' => 'Проверьте контакт. Для Telegram укажите @ник, для MAX — номер или ссылку на профиль.'];
        }
        $summary = $form['summary'] ?? $draft['summary'];
        if (!is_string($summary) || !mb_check_encoding($summary, 'UTF-8') || mb_strlen($summary) > Settings::MAX_MESSAGE_LENGTH
            || ChatInput::hasSecret($summary)) {
            return ['error' => 'Проверьте описание задачи. Пароли, коды и ключи в заявке указывать нельзя.'];
        }
        $summary = trim(str_replace('[контакт скрыт]', '', ChatInput::clean($summary, true)));
        $this->state['draft'] = array_replace($draft, [
            'id' => $this->newId(),
            'channel' => $channel,
            'value' => $value,
            'summary' => $summary !== '' ? $summary : 'Хочу поговорить с менеджером IMPRO.',
        ]);
        return [];
    }

    private function submitContact(array $contact): array
    {
        if (!ChatLeadStore::enabled()) {
            return $this->startDraft();
        }
        $contactHash = hash('sha256', $contact['channel'] . ':' . $contact['value']);
        if (empty($this->state['awaitingContact']) && !isset($this->state['draft'])
            && ($this->state['lastContactHash'] ?? null) === $contactHash && isset($this->state['receipt'])) {
            return $this->accepted($this->state['receipt']);
        }
        $this->startDraft();
        $draft = $this->state['draft'];
        if (($draft['channel'] ?? null) !== $contact['channel'] || ($draft['value'] ?? null) !== $contact['value']) {
            $draft['id'] = $this->newId();
        }
        $this->state['draft'] = array_replace($draft, $contact, ['automatic' => true]);
        $result = $this->submit($draft['id'], true);
        if (!isset($result['error'])) {
            $this->state['lastContactHash'] = $contactHash;
        }
        return $result;
    }

    private function submit(string $attempt, bool $automatic = false): array
    {
        $receipt = $this->state['receipts'][$attempt] ?? null;
        if ($receipt !== null) {
            $this->state['receipt'] = $receipt;
            return $this->accepted($receipt);
        }
        $draft = $this->state['draft'] ?? null;
        if (!ChatLeadStore::enabled() || !$draft || $attempt !== $draft['id'] || !isset($draft['value'])
            || $draft['consent'] !== ChatLeadStore::consentVersion()) {
            return ['error' => 'Черновик истёк или изменился. Проверьте данные перед отправкой.'];
        }
        try {
            $id = ChatLeadStore::save($draft);
        } catch (\RuntimeException $error) {
            error_log('[IMPRO AI] Lead storage unavailable (' . get_class($error) . ').');
            return ['scenarioId' => 'S17', 'leadStorageError' => true, 'error' => 'Заявку не удалось отправить. Попробуйте ещё раз или напишите нам напрямую.'];
        }
        $receipt = [
            'id' => $id,
            'channel' => self::CHANNELS[$draft['channel']],
            'automatic' => $automatic,
            'message' => 'Спасибо! Заявка №' . $id . ' принята. Мы свяжемся с вами в ближайшее время.',
        ];
        unset($this->state['draft'], $this->state['task'], $this->state['page'], $this->state['type'], $this->state['service'],
            $this->state['awaitingContact'], $this->state['pendingChannel'], $this->state['lastContactHash']);
        $this->state['receipt'] = $receipt;
        $this->state['receipts'][$attempt] = $receipt;
        $this->state['receipts'] = array_slice($this->state['receipts'], -20, null, true);
        return $this->accepted($receipt);
    }

    private function accepted(array $receipt): array
    {
        if (!empty($receipt['automatic'])) {
            return ['scenarioId' => 'S15', 'reply' => $receipt['message']];
        }
        return $this->result('S15', $receipt['message'] ?? 'Спасибо! Заявка №' . $receipt['id'] . ' принята. Мы свяжемся с вами в ближайшее время.');
    }

    private function cancel(): array
    {
        $draft = isset($this->state['draft']);
        unset($this->state['draft'], $this->state['awaitingContact'], $this->state['pendingChannel']);
        $this->state['declined'] = true;
        if (!$draft && isset($this->state['receipt'])) {
            return $this->result('S16', 'Заявка №' . $this->state['receipt']['id'] . ' уже принята. Для изменения свяжитесь с IMPRO напрямую.');
        }
        return $this->result('S16', $draft ? 'Черновик отменён, заявка не отправлена.' : 'Можно продолжить консультацию без контакта.');
    }

    private function reset(): array
    {
        $this->state = array_intersect_key($this->state, array_flip(['turns', 'cooldown', 'offTopic', 'receipts']));
        return [];
    }

    private function cooldown(): array
    {
        $seconds = $this->state['cooldown'] - time();
        return $this->result('S14', 'Чат временно ограничен. Попробуйте через ' . max(1, (int) ceil($seconds / 60)) . ' мин. или свяжитесь с нами напрямую.')
            + ['retryAfter' => $seconds];
    }

    private function newId(): string
    {
        return bin2hex(random_bytes(16));
    }
}
