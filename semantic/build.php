<?php

use Alver\Impro\AiAssistant\KnowledgeSearch;

if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__);
$web = require __DIR__ . '/web-root.php';
require_once $web . '/vendor/autoload.php';
require_once $web . '/local/modules/impro.aiassistant/src/KnowledgeSearch.php';

function buildVectors(string $path, string $previous, array $fragments): void
{
    $index = new PDO('sqlite:' . $path);
    $lookup = null;
    if (is_file($previous)) {
        $old = new PDO('sqlite:' . $previous);
        if ($old->query("SELECT 1 FROM sqlite_master WHERE name='knowledge_e5'")->fetchColumn()) {
            $lookup = $old->prepare('SELECT vector FROM knowledge_e5 WHERE hash = ? LIMIT 1');
        }
    }

    $index->beginTransaction();
    $index->exec('CREATE TABLE knowledge_e5 (id INTEGER PRIMARY KEY, hash TEXT NOT NULL, vector BLOB NOT NULL)');
    $index->exec('CREATE INDEX knowledge_hash ON knowledge_e5(hash)');
    $insert = $index->prepare('INSERT INTO knowledge_e5 VALUES (?, ?, ?)');
    $computed = $total = 0;
    foreach ($fragments as $id => $fragment) {
        // Assistant accepts only service passages here. Prices and templates have their own handlers.
        if (!str_contains($fragment['context'], '[Карточка услуги](/services/')
            || preg_match('/^\*\*(?:Актуальная цена|Цена на странице|Стоимость уточняется|Уточнение цены)/u', $fragment['text'])) {
            continue;
        }
        $text = preg_replace('~\[([^\]]+)\]\([^)]+\)~u', '$1', $fragment['text']);
        $input = $fragment['title'] . '. ' . trim(str_replace('**', '', $text), " -\n\r");
        $hash = hash('sha256', "multilingual-e5-small:0.0.10\0" . $input);
        $lookup?->execute([$hash]);
        $vector = $lookup?->fetchColumn();
        if (!is_string($vector) || strlen($vector) !== 384 * 4) {
            $vector = pack('g*', ...e5()->_encode_passage($input));
            if (strlen($vector) !== 384 * 4) {
                throw new RuntimeException('Unexpected E5 dimension');
            }
            $computed++;
        }
        $insert->bindValue(1, $id, PDO::PARAM_INT);
        $insert->bindValue(2, $hash);
        $insert->bindValue(3, $vector, PDO::PARAM_LOB);
        $insert->execute();
        $total++;
    }
    $index->commit();
    printf("E5: %d computed, %d reused.\n", $computed, $total - $computed);
}

$source = $argv[1] ?? $root . '/knowledge-base.md';
$target = $argv[2] ?? $web . '/bitrix/php_interface/impro-ai-knowledge.sqlite';
$markdown = file_get_contents($source);
if (!$markdown || !mb_check_encoding($markdown, 'UTF-8')) {
    throw new RuntimeException('Invalid Markdown');
}
$directory = realpath(dirname($target));
if (!$directory || !is_writable($directory)) {
    throw new RuntimeException('Index directory missing or not writable');
}
$target = $directory . '/' . basename($target);
require __DIR__ . '/model.php';
printf("Indexed %d fragments.\n", (new KnowledgeSearch($target))->rebuild($markdown, 'buildVectors'));
