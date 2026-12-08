<?php

namespace Alver\Impro;

/** Подготовка необязательных HTML-блоков статьи из свойств инфоблока. */
final class BlogArticle
{
    public static function hasContent(string $html): bool
    {
        $html = preg_replace('~<!--.*?-->|<(script|style)\b[^>]*>.*?</\1>~is', '', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\s\x{00a0}\x{200b}\x{feff}]+/u', '', $text);

        return $text !== '' || (bool)preg_match('~<(img|video|audio|iframe|svg)\b~i', $html);
    }

    public static function renderValue($value): string
    {
        if (is_array($value)) {
            $text = (string)($value['TEXT'] ?? '');
            $type = strtoupper((string)($value['TYPE'] ?? 'TEXT'));
        } else {
            $text = (string)$value;
            $type = 'TEXT';
        }

        return $type === 'HTML' ? $text : nl2br(htmlspecialcharsbx($text));
    }

    public static function getBlocks(array $property): array
    {
        $values = $property['~VALUE'] ?? ($property['VALUE'] ?? []);
        $descriptions = $property['~DESCRIPTION'] ?? ($property['DESCRIPTION'] ?? []);
        $blocks = [];

        foreach ((array)$values as $index => $value) {
            $html = self::renderValue($value);
            if (!self::hasContent($html)) {
                continue;
            }

            $blocks[] = [
                'HTML' => $html,
                'LABEL' => trim((string)($descriptions[$index] ?? '')),
                'WIDE' => (bool)preg_match('~class\s*=\s*["\'][^"\']*\bblog-article__wide\b~i', $html),
            ];
        }

        return $blocks;
    }
}
