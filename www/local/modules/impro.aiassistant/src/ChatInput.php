<?php

namespace Alver\Impro\AiAssistant;

final class ChatInput
{
    private const EMAIL = '~(?<![\w.%+\-])[\w.%+\-]+@[\w\-]+(?:\.[\w\-]+)+~u';
    private const PHONE = '~(?<![\p{L}\p{N}])(?:\+\h*|\()?\d(?:[().\h\p{Pd}]*\d){9,14}(?![\p{L}\p{N}])~u';
    private const NICK = '[a-z][a-z0-9_]{3,31}';
    private const TG_LINK = '(?:https?://)?(?:www\.)?t\.me/';
    private const TELEGRAM = '~(?<![\w./+%-])(?:' . self::TG_LINK . '|@)' . self::NICK . '/?(?![\w/])~iu';
    private const TG_NAME = '~\b(?:тг|телеграмм?|tg|telegram)(?:\h*[:—-]\h*|\h+)\K(?!mini\s+apps?\b|bots?\b)' . self::NICK . '(?![\w@]|\.\w)~iu';
    private const MAX_PROFILE = '~(?<![\w./])(?:https?://)?max\.ru/u/[a-z0-9_-]+/?(?![\w/-])~iu';
    private const MAX_PHONE = '~\b(?:max|макс)\h*[:—-]?\h*(?=[+(\d])~iu';
    private const URL = '~\b(?:[a-z][a-z0-9+.-]*://|www\.)[^\s<>"\']+~iu';

    public static function hasSecret(string $message): bool
    {
        return (bool) preg_match(
            '~\b(?:парол\p{L}*|password|секрет\p{L}*|токен\p{L}*|api[ _-]?key|ключ\s+доступа|код\s+(?:из\s+смс|подтверждения|доступа)|cv[cv]|pin)\s*(?:(?:[:=]|[-—]|это\b)\s*\S|\d{3,})|\b(?:пароль|password|токен|api[ _-]?key)\h+[a-z0-9_.!@#$%&*+/-]{4,}\h*\z|(?<![\d+])\d(?:[ -]?\d){12,18}(?![ -]?\d)|\b(?:sk-[a-zA-Z0-9_-]{12,}|gh[pousr]_[a-zA-Z0-9]{16,}|AKIA[A-Z0-9]{16})\b|-----BEGIN [A-Z ]*PRIVATE KEY-----~iu',
            $message,
        );
    }

    public static function clean(string $message, bool $keepPublicUrls = false): string
    {
        if (self::hasSecret($message)) {
            return '';
        }
        $message = preg_replace_callback(self::URL, static function (array $match) use ($keepPublicUrls): string {
            $url = parse_url(rtrim($match[0], '.,!?;)'));
            if (!$keepPublicUrls || !$url || !in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)
                || empty($url['host']) || isset($url['user']) || isset($url['pass'])
                || in_array(strtolower($url['host']), ['t.me', 'wa.me', 'max.ru', 'www.t.me'], true)) {
                return '[ссылка скрыта]';
            }
            return strtolower($url['scheme']) . '://' . $url['host'] . ($url['path'] ?? '');
        }, $message);
        return trim(preg_replace([self::EMAIL, self::MAX_PROFILE, self::TELEGRAM, self::TG_NAME, self::PHONE], '[контакт скрыт]', $message));
    }

    public static function looksLikeContact(string $message): bool
    {
        return (bool) preg_match('~@|(?:t\.me|max\.ru)/|\A(?:(?:телефон|тел|макс|max)\h*[:—-]?\h*)?[+(\d][\d().\h\p{Pd}]*\z~iu', trim($message));
    }

    public static function contact(string $message): ?array
    {
        $phoneChannel = preg_match(self::MAX_PHONE, $message) ? 'max' : 'phone';
        foreach (['email' => self::EMAIL, 'max' => self::MAX_PROFILE, 'telegram' => self::TELEGRAM] as $channel => $pattern) {
            if (preg_match($pattern, $message, $match) && ($value = self::validate($channel, $match[0])) !== null) {
                return ['channel' => $channel, 'value' => $value];
            }
        }
        if (preg_match(self::TG_NAME, $message, $match)) {
            return ['channel' => 'telegram', 'value' => '@' . $match[0]];
        }
        if (preg_match(self::PHONE, $message, $match) && ($phone = self::phone($match[0])) !== null) {
            return ['channel' => $phoneChannel, 'value' => $phone];
        }
        return null;
    }

    private static function phone(string $value): ?string
    {
        if (!preg_match('~\A\+?[0-9().\h\p{Pd}]+\z~u', $value)) {
            return null;
        }
        $digits = preg_replace('~\D~', '', $value);
        if (str_starts_with($value, '+')) {
            return preg_match('~\A[1-9][0-9]{9,14}\z~', $digits) ? '+' . $digits : null;
        }
        return preg_match('~\A[78]?([349]\d{9})\z~', $digits, $match) ? '+7' . $match[1] : null;
    }

    public static function validate(string $channel, string $value): ?string
    {
        $value = trim($value);
        if (strlen($value) > 254 || self::hasSecret($value)) {
            // Explicitly international numbers may contain 13–15 digits.
            if ($channel !== 'phone' || !str_starts_with($value, '+') || strlen($value) > 40) {
                return null;
            }
        }
        return match ($channel) {
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ?: null,
            'telegram' => preg_match('~\A(?:' . self::TG_LINK . '|@)?(' . self::NICK . ')/?\z~i', $value, $match)
                ? '@' . $match[1] : null,
            'phone' => self::phone($value),
            'max' => preg_match('~\A(?:https?://)?max\.ru/u/([a-z0-9_-]+)/?\z~i', $value, $match)
                ? 'https://max.ru/u/' . $match[1] : self::phone($value),
            default => null,
        };
    }
}
