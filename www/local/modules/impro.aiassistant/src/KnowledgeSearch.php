<?php

namespace Alver\Impro\AiAssistant;

use PDO;
use RuntimeException;
use TeamTNT\TNTSearch\Engines\SqliteEngine;
use TeamTNT\TNTSearch\Indexer\TNTIndexer;
use TeamTNT\TNTSearch\TNTSearch;

final class KnowledgeSearch
{
    private const MAX_RESULTS = 3;
    private const MIN_RELATIVE_SCORE = 0.6;
    private const STOP_WORDS = [
        'а', 'бы', 'в', 'вы', 'для', 'до', 'и', 'из', 'или', 'к', 'ли',
        'мне', 'мы', 'на', 'над', 'не', 'но', 'о', 'об', 'от', 'по', 'под',
        'при', 'про', 'с', 'со', 'у', 'это', 'я', 'как', 'что', 'какой',
        'какая', 'какие', 'можно', 'нужно', 'есть', 'вас', 'вам', 'ваш',
        'пожалуйста', 'расскажите', 'подскажите', 'скажите', 'здравствуйте', 'привет',
        'просто', 'вопрос', 'сколько', 'стоит', 'стоить', 'стоимость', 'стоимости',
        'цена', 'цены', 'цену', 'цене',
    ];

    public function __construct(
        private readonly string $indexPath = __DIR__ . '/../../../../bitrix/php_interface/impro-ai-knowledge.sqlite',
    ) {
    }

    public function rebuild(string $markdown): int
    {
        $fragments = $this->fragments($markdown);
        if ($fragments === []) {
            throw new RuntimeException('The knowledge base has no searchable sections.');
        }

        $temporaryPath = $this->indexPath . '.' . bin2hex(random_bytes(8)) . '.sqlite';
        try {
            $this->buildIndex($temporaryPath, $fragments);
            if (!rename($temporaryPath, $this->indexPath)) {
                throw new RuntimeException('Could not publish the knowledge index.');
            }
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }

        return count($fragments);
    }

    /** @return list<array{title: string, context: string, score: float}> */
    public function search(string $question): array
    {
        $query = $this->searchText($question);
        if ($query === '' || !is_file($this->indexPath)) {
            return [];
        }

        $search = $this->openSearch($this->indexPath);
        $search->selectIndex(basename($this->indexPath));
        $matches = $search->search($query, self::MAX_RESULTS);

        // Read text from the same SQLite connection used for ranking. A rebuild
        // may replace the file while this request still uses the previous index.
        $statement = $this->sqliteEngine($search)->index->prepare(
            'SELECT title, context FROM knowledge_fragments WHERE id = ?'
        );
        $results = [];
        $bestScore = (float) reset($matches['docScores']);
        foreach ($matches['ids'] as $id) {
            $score = (float) $matches['docScores'][$id];
            if ($score < $bestScore * self::MIN_RELATIVE_SCORE) {
                break;
            }
            $statement->execute([$id]);
            $fragment = $statement->fetch(PDO::FETCH_ASSOC);
            if ($fragment !== false) {
                $results[] = [
                    'title' => (string) $fragment['title'],
                    'context' => (string) $fragment['context'],
                    'score' => $score,
                ];
            }
        }

        return $results;
    }

    /** @param list<array{title: string, text: string, context: string}> $fragments */
    private function buildIndex(string $path, array $fragments): void
    {
        $source = new PDO('sqlite::memory:');
        $source->exec('CREATE TABLE documents (id INTEGER PRIMARY KEY, title TEXT NOT NULL, content TEXT NOT NULL)');
        $addDocument = $source->prepare('INSERT INTO documents VALUES (?, ?, ?)');
        foreach ($fragments as $id => $fragment) {
            $addDocument->execute([$id, $this->searchText($fragment['title']), $this->searchText($fragment['text'])]);
        }

        $search = $this->openSearch($path);
        $engine = $this->sqliteEngine($search);
        $engine->setDatabaseHandle($source);
        $indexer = new TNTIndexer($engine);
        $indexer->disableOutput(true);
        $indexer->createIndex(basename($path));
        $indexer->setLanguage('russian');
        $indexer->query('SELECT id, title, content FROM documents ORDER BY id');
        $indexer->run();

        $index = $engine->index;
        $index->beginTransaction();
        $index->exec('CREATE TABLE knowledge_fragments (id INTEGER PRIMARY KEY, title TEXT NOT NULL, context TEXT NOT NULL)');
        $addFragment = $index->prepare('INSERT INTO knowledge_fragments VALUES (?, ?, ?)');
        foreach ($fragments as $id => $fragment) {
            $addFragment->execute([$id, $fragment['title'], $fragment['context']]);
        }
        $index->commit();
    }

    private function openSearch(string $path): TNTSearch
    {
        $search = new TNTSearch();
        $search->loadConfig([
            'driver' => 'sqlite',
            'engine' => SqliteEngine::class,
            'storage' => dirname($path),
            'wal' => false,
        ]);
        return $search;
    }

    private function sqliteEngine(TNTSearch $search): SqliteEngine
    {
        $engine = $search->engine;
        if (!$engine instanceof SqliteEngine) {
            throw new RuntimeException('The knowledge index requires the TNTSearch SQLite engine.');
        }

        return $engine;
    }

    /** @return list<array{title: string, text: string, context: string}> */
    private function fragments(string $markdown): array
    {
        $sections = preg_split('/^#{2,4} +(.+)$/m', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE);
        $fragments = [];
        for ($offset = 1; $offset + 1 < count($sections); $offset += 2) {
            $title = trim($sections[$offset]);
            if (in_array($title, ['Как отвечать о стоимости и сроках', 'Каталог услуг'], true)) {
                continue;
            }

            $body = trim($sections[$offset + 1]);
            $paragraphs = preg_split('/\R\h*\R|\R(?=- )/u', $body, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $commercial = preg_match('/^\*\*(Цена на странице|Стоимость уточняется)/u', $body)
                ? trim($paragraphs[0] ?? '') : '';
            $priceNote = preg_match('/^\*\*Уточнение цены\.\*\* .+$/mu', $body, $note) ? trim($note[0]) : '';
            foreach ($paragraphs as $paragraph) {
                $text = trim($paragraph);
                if ($text === '' || $text === '**Частые вопросы**') {
                    continue;
                }

                // Preserve the price, qualifications and source even when an FAQ ranks first.
                $context = implode("\n", array_unique(array_filter([$commercial, $priceNote, $text])));
                $fragments[] = ['title' => $title, 'text' => $text, 'context' => $context];
            }
        }

        return $fragments;
    }

    private function searchText(string $text): string
    {
        $text = preg_replace('/\]\([^\n)]*\)/u', ' ', $text) ?? '';
        $text = str_replace('ё', 'е', mb_strtolower($text, 'UTF-8'));
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode(' ', array_diff($tokens, self::STOP_WORDS));
    }
}
