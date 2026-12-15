<?php

namespace Alver\Impro\AiAssistant;

final class PublicContacts
{
    public static function reply(string $query): array
    {
        $links = [
            'phone' => ['label' => '+7 993 347 76 18', 'href' => 'tel:+79933477618'],
            'email' => ['label' => 'marketing@impro.pro', 'href' => 'mailto:marketing@impro.pro'],
            'telegram' => ['label' => 'Telegram IMpro', 'href' => 'https://t.me/impro_pro'],
        ];
        $channel = match (true) {
            preg_match('/телефон|позвонить/u', $query) === 1 => 'phone',
            preg_match('/почт|e-?mail/u', $query) === 1 => 'email',
            preg_match('/телеграм|telegram/u', $query) === 1 => 'telegram',
            in_array($query, ['max', 'whatsapp'], true) => 'unavailable',
            default => null,
        };
        $links = $channel === null ? array_values($links) : (isset($links[$channel]) ? [$links[$channel]] : []);
        $links[] = ['label' => 'Страница контактов', 'href' => '/contacts/'];
        return [
            'scenarioId' => 'S11',
            'reply' => $channel === 'unavailable' ? 'Этот канал пока недоступен. Выберите способ связи на странице контактов.' : 'Можно связаться с IMPRO напрямую.',
            'links' => $links,
        ];
    }
}
