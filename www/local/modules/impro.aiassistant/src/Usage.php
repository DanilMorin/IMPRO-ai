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

    public static function record(mixed $usage): ?array
    {
        $input = $usage['prompt_tokens'] ?? null;
        $output = $usage['completion_tokens'] ?? null;
        if (!is_int($input) || !is_int($output) || $input < 0 || $output < 0) {
            return null;
        }

        Application::getConnection()->queryExecute(
            'INSERT INTO b_impro_ai_usage (INPUT_TOKENS, OUTPUT_TOKENS) VALUES (' . $input . ', ' . $output . ')'
        );

        return [
            'input' => $input,
            'output' => $output,
            'total' => $input + $output,
        ];
    }

    public static function totals(): array
    {
        $row = Application::getConnection()->query(
            'SELECT COALESCE(SUM(INPUT_TOKENS), 0) AS INPUT_TOKENS,
                    COALESCE(SUM(OUTPUT_TOKENS), 0) AS OUTPUT_TOKENS
             FROM b_impro_ai_usage'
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
