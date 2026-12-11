<?php

use Alver\Impro\AiAssistant\RequestQuota;
use Alver\Impro\AiAssistant\Settings;
use Alver\Impro\AiAssistant\Usage;
use Bitrix\Main\Loader;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function billingDate(string $value): DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Europe/Moscow'));
    if ($date === false || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Use YYYY-MM-DD for billing dates.');
    }

    return $date;
}

function billingMicrorubles(string $amount): int
{
    if (!preg_match('/\A(-?)([0-9]+)(?:\.([0-9]+))?\z/', $amount, $parts)) {
        throw new RuntimeException('Invalid cost in a matched billing row.');
    }
    $fraction = str_pad($parts[3] ?? '', 7, '0');
    $rounded = (int) substr($fraction, 0, 6) + (int) ($fraction[6] >= '5');
    $value = (int) $parts[2] * 1000000 + $rounded;

    return $parts[1] === '-' ? -$value : $value;
}

/** @return array<string, array{cost: int, rows: int}> */
function billingCosts(string $path, string $folder, array $skuIds, string $from, string $to): array
{
    $file = fopen($path, 'rb');
    if ($file === false) {
        throw new RuntimeException('Could not open Yandex Cloud Billing CSV.');
    }

    try {
        $head = fgetcsv($file, 0, ',', '"', '');
        if ($head === false) {
            throw new RuntimeException('Billing CSV is empty.');
        }
        $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
        $columns = array_flip($head);
        foreach (['date', 'folder_id', 'sku_id', 'currency', 'cost'] as $name) {
            if (!isset($columns[$name])) {
                throw new RuntimeException('Missing billing CSV column: ' . $name);
            }
        }

        $costs = [];
        while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count($head)) {
                throw new RuntimeException('Invalid number of fields in billing CSV.');
            }
            if ($row[$columns['folder_id']] !== $folder || !in_array($row[$columns['sku_id']], $skuIds, true)) {
                continue;
            }

            $date = billingDate($row[$columns['date']])->format('Y-m-d');
            if ($date < $from || $date > $to) {
                continue;
            }
            if ($row[$columns['currency']] !== 'RUB') {
                throw new RuntimeException('The matched billing rows must be in RUB.');
            }
            $costs[$date] ??= ['cost' => 0, 'rows' => 0];
            $costs[$date]['cost'] += billingMicrorubles($row[$columns['cost']]);
            ++$costs[$date]['rows'];
        }

        return $costs;
    } finally {
        fclose($file);
    }
}

try {
    if ($argc < 6) {
        throw new InvalidArgumentException('Usage: php billing.php <export.csv> <from> <to> <folder-id> <sku-id> [<sku-id> ...]');
    }
    [, $path, $from, $to, $folder] = $argv;
    $start = billingDate($from);
    $end = billingDate($to);
    if ($end < $start || $folder === '') {
        throw new InvalidArgumentException('Provide an ordered date range and a billing folder ID.');
    }
    $billed = billingCosts($path, $folder, array_slice($argv, 5), $from, $to);

    $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 4);
    define('NO_KEEP_STATISTIC', true);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
    if (!Loader::includeModule('impro.aiassistant')) {
        throw new RuntimeException('The impro.aiassistant module is unavailable.');
    }

    $unknownByDay = [];
    $quota = new RequestQuota();
    foreach ($quota->unknownCalls($start->getTimestamp(), $end->modify('+1 day')->getTimestamp()) as $call) {
        $time = (new DateTimeImmutable('@' . $call['started_at']))->setTimezone($start->getTimezone());
        $unknownByDay[$time->format('Y-m-d')][] = [
            'ticket' => $call['ticket'],
            'started_at' => $time->format(DATE_ATOM),
            'provider_request_id' => $call['provider_request_id'],
            'reserved_rub' => $call['reserved_cost'] / Settings::COST_UNITS_PER_RUBLE,
        ];
    }

    $days = [];
    $estimatedTotal = $billedTotal = $coveredEstimate = 0;
    for ($date = $start; $date <= $end; $date = $next) {
        $next = $date->modify('+1 day');
        $key = $date->format('Y-m-d');
        $usage = Usage::totals($date->getTimestamp(), $next->getTimestamp());
        $estimated = RequestQuota::cost($usage['input'], $usage['output']) * intdiv(1_000_000, Settings::COST_UNITS_PER_RUBLE);
        $provider = $billed[$key] ?? null;
        $estimatedTotal += $estimated;
        if ($provider !== null) {
            $billedTotal += $provider['cost'];
            $coveredEstimate += $estimated;
        }
        $days[] = [
            'date' => $key,
            'input_tokens' => $usage['input'],
            'output_tokens' => $usage['output'],
            'estimated_rub_uncached_rate' => $estimated / 1000000,
            'calls_without_usage' => $unknownByDay[$key] ?? [],
            'billing_rows' => $provider['rows'] ?? 0,
            'billed_rub_before_credits' => $provider === null ? null : $provider['cost'] / 1000000,
            'difference_rub' => $provider === null ? null : ($provider['cost'] - $estimated) / 1000000,
        ];
    }

    echo json_encode([
        'timezone' => 'Europe/Moscow',
        'days' => $days,
        'totals' => [
            'estimated_rub_uncached_rate' => $estimatedTotal / 1000000,
            'days_with_billing_rows' => count($billed),
            'billed_rub_before_credits' => $billed === [] ? null : $billedTotal / 1000000,
            'difference_rub_on_days_with_billing_rows' => $billed === [] ? null : ($billedTotal - $coveredEstimate) / 1000000,
        ],
    ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
