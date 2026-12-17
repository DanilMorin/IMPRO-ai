<?php

namespace Alver\Impro\AiAssistant;

use PDO;

final class SemanticSearch
{
    // Midpoint between the hardest negative and weakest correct top hit in semantic/evaluate.php.
    public const THRESHOLD = 0.839631;

    /** E5 normalizes both vectors to unit length, so their dot product is cosine similarity. */
    public static function scores(PDO $index, array $query): array
    {
        if (count($query) !== 384) {
            return [];
        }
        $scores = [];
        foreach ($index->query('SELECT id, vector FROM knowledge_e5') as $row) {
            if (strlen($row['vector']) !== 384 * 4) {
                continue;
            }
            $score = 0.0;
            foreach (unpack('g*', $row['vector']) as $i => $value) {
                $score += $value * $query[$i - 1];
            }
            if (is_finite($score) && $score <= 1.000001) {
                $scores[$row['id']] = $score;
            }
        }
        arsort($scores);
        return $scores;
    }

    public static function query(string $question): array
    {
        $dir = dirname(__DIR__, 5) . '/semantic';
        $php = getenv('IMPRO_E5_PHP') ?: PHP_BINDIR . '/php';
        if (PHP_OS_FAMILY !== 'Linux' || !function_exists('proc_open') || !is_executable($php)
            || !is_file($dir . '/model.php') || !is_file($dir . '/vendor/autoload.php')) {
            return [];
        }

        // Keep FFI and native library failures outside the web process.
        $process = @proc_open([$php, $dir . '/model.php'], [
            ['pipe', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'a'],
        ], $pipes, $dir);
        if (!is_resource($process)) {
            return [];
        }
        try {
            @fwrite($pipes[0], mb_substr($question, 0, 500));
            fclose($pipes[0]);
            // A 1536-byte binary response fits in one pipe write. Bound cold starts and hangs.
            $deadline = microtime(true) + 10;
            while (proc_get_status($process)['running']) {
                if (microtime(true) >= $deadline) {
                    proc_terminate($process, 9);
                    return [];
                }
                usleep(20000);
            }
            $result = stream_get_contents($pipes[1]);
            return strlen($result) === 384 * 4 ? array_values(unpack('g*', $result)) : [];
        } finally {
            fclose($pipes[1]);
            proc_close($process);
        }
    }
}
