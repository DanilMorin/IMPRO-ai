<?php

namespace Alver\Impro\AiAssistant;

use Bitrix\Main\Application;

final class Usage
{
    public static function install(): void
    {
        Application::getConnection()->queryExecute(
            'CREATE TABLE IF NOT EXISTS b_impro_ai_usage (
                ID BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                CREATED_AT TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INPUT_TOKENS INT UNSIGNED NOT NULL,
                OUTPUT_TOKENS INT UNSIGNED NOT NULL,
                PRIMARY KEY (ID)
            ) ENGINE=InnoDB'
        );
    }

    /** @return array{input: int, output: int, total: int}|null */
    public static function fromProvider(mixed $usage): ?array
    {
        if (!is_array($usage)) {
            return null;
        }

        $input = $usage['prompt_tokens'] ?? null;
        $output = $usage['completion_tokens'] ?? null;
        if (!is_int($input) || !is_int($output) || $input < 0 || $output < 0) {
            return null;
        }

        return [
            'input' => $input,
            'output' => $output,
            'total' => $input + $output,
        ];
    }

    /** @param array{input: int, output: int, total: int}|null $usage */
    public static function record(?array $usage, int $startedAt): void
    {
        if ($usage !== null) {
            Application::getConnection()->queryExecute(
                'INSERT INTO b_impro_ai_usage (CREATED_AT, INPUT_TOKENS, OUTPUT_TOKENS) VALUES (FROM_UNIXTIME('
                . $startedAt . '), ' . $usage['input'] . ', ' . $usage['output'] . ')'
            );
        }
    }

    public static function totals(?int $since = null, ?int $until = null): array
    {
        $conditions = [];
        if ($since !== null) {
            $conditions[] = 'CREATED_AT >= FROM_UNIXTIME(' . $since . ')';
        }
        if ($until !== null) {
            $conditions[] = 'CREATED_AT < FROM_UNIXTIME(' . $until . ')';
        }
        $row = Application::getConnection()->query(
            'SELECT COALESCE(SUM(INPUT_TOKENS), 0) AS INPUT_TOKENS,
                    COALESCE(SUM(OUTPUT_TOKENS), 0) AS OUTPUT_TOKENS
             FROM b_impro_ai_usage' . ($conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions))
        )->fetch();
        $input = (int) $row['INPUT_TOKENS'];
        $output = (int) $row['OUTPUT_TOKENS'];

        return [
            'input' => $input,
            'output' => $output,
            'total' => $input + $output,
        ];
    }
}
