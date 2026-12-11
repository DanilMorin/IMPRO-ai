<?php

use Alver\Impro\AiAssistant\KnowledgeSearch;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 4) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/src/KnowledgeSearch.php';

$search = new KnowledgeSearch();

try {
    $command = $argv[1] ?? '';
    $argument = $argv[2] ?? '';
    switch ($command) {
        case 'build':
            $source = $argument !== '' ? $argument : dirname(__DIR__, 5) . '/knowledge-base.md';
            $markdown = $source === '-' ? stream_get_contents(STDIN) : file_get_contents($source);
            if ($markdown === false || !mb_check_encoding($markdown, 'UTF-8')) {
                throw new RuntimeException('Could not read the knowledge base as UTF-8.');
            }
            printf("Indexed %d knowledge fragments.\n", $search->rebuild($markdown));
            break;
        case 'search':
            if (trim($argument) === '') {
                throw new InvalidArgumentException('Provide a search question.');
            }
            echo json_encode($search->search($argument), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), PHP_EOL;
            break;
        case 'evaluate':
            require_once __DIR__ . '/evaluate-knowledge.php';
            $source = $argument !== '' ? $argument : dirname(__DIR__, 5) . '/knowledge-base.md';
            exit(evaluateKnowledge($source));
        default:
            fwrite(STDERR, "Usage: php knowledge.php build [markdown-file|-], search <question>, or evaluate [markdown-file]\n");
            exit(2);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
