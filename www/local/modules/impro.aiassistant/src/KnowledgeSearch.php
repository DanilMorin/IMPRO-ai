<?php

namespace Alver\Impro\AiAssistant;

use PDO;
use RuntimeException;
use TeamTNT\TNTSearch\Engines\SqliteEngine;
use TeamTNT\TNTSearch\Indexer\TNTIndexer;
use TeamTNT\TNTSearch\Stemmer\RussianStemmer;
use TeamTNT\TNTSearch\TNTSearch;

require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/SemanticSearch.php';
require_once __DIR__ . '/ShortAnswer.php';

final class KnowledgeSearch
{
    public const SERVICE_URL = Settings::SERVICE_URL;

    public function __construct(
        private readonly string $indexPath = __DIR__ . '/../../../../bitrix/php_interface/impro-ai-knowledge.sqlite',
        private readonly ?\Closure $embedQuery = null,
    ) {
    }

    public function rebuild(string $markdown, ?callable $buildVectors = null): int
    {
        $fragments = $this->fragments($markdown);
        if ($fragments === []) {
            throw new RuntimeException('The knowledge base has no searchable sections.');
        }

        $temporaryPath = $this->indexPath . '.' . bin2hex(random_bytes(8)) . '.sqlite';
        try {
            $this->buildIndex($temporaryPath, $fragments);
            if ($buildVectors !== null) {
                $buildVectors($temporaryPath, $this->indexPath, $fragments);
            }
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

    /** @return array{reply: string, link: array{label: string, href: string}}|null */
    public function contactReply(string $question): ?array
    {
        $query = $this->searchText($question);
        $contactWords = 'связаться|позвонить|написать|поговорить|контакт\p{L}*|телефон\p{L}*|почт\p{L}*|email|менеджер\p{L}*';
        $formWords = 'оставить|отправить|подать|заявк\p{L}*|форм\p{L}*|консультаци\p{L}*';
        $commonWords = 'вами|вашими|ваши|вашей|вашего|компани\p{L}*|агентств\p{L}*|impro|номер|каков|куда|где|дайте|найти';
        if (!preg_match('/(?:^| )(?:' . $contactWords . ')(?: |$)/u', $query)
            || !preg_match('/^(?:(?:' . $contactWords . '|' . $formWords . '|' . $commonWords . ')(?: |$))+$/u', $query)) {
            return null;
        }

        return $this->contactDetails((bool) preg_match('/\bменеджер\p{L}*\b/u', $query));
    }

    /** @return array{reply: string, link: array{label: string, href: string}}|null */
    public function contactDetails(bool $manager = false): ?array
    {
        return $this->sectionReply($manager ? Settings::MANAGER_SECTION : Settings::CONTACT_SECTION);
    }

    /** @return array{reply: string, link: array{label: string, href: string}}|null */
    public function sectionReply(string $title, ?string $requiredLink = null): ?array
    {
        if (!is_file($this->indexPath)) {
            return null;
        }

        $index = new PDO('sqlite:' . $this->indexPath);
        $statement = $index->prepare('SELECT context FROM knowledge_fragments WHERE title = ? AND instr(context, ?) > 0 ORDER BY id LIMIT 1');
        $statement->execute([$title, $requiredLink === null ? '](' : '](' . $requiredLink . ')']);
        $context = $statement->fetchColumn();
        $link = '~\A(?:- )?(.+) \[([^\]]+)\]\(((?:https://dev\.impro\.pro)?/#[a-z0-9_-]+|/(?:cases/|reviews/|contacts/)?)\)\.?\z~u';
        if (!is_string($context) || !preg_match($link, $context, $parts)) {
            return null;
        }

        return [
            'reply' => preg_replace('~\[([^\]]+)\]\([^)]+\)~u', '$1', $parts[1]),
            'link' => ['label' => $parts[2], 'href' => $parts[3]],
        ];
    }

    public function publicCases(string $question): array
    {
        if (!is_file($this->indexPath)) {
            return [];
        }
        $index = new PDO('sqlite:' . $this->indexPath);
        $rows = $index->query("SELECT context FROM knowledge_fragments WHERE title = 'Кейсы' ORDER BY id");
        $terms = array_map([RussianStemmer::class, 'stem'], array_filter(explode(' ', $this->searchText($question, [
            'кейс', 'кейсы', 'кейсов', 'портфолио', 'пример', 'примеры', 'похожие', 'похожий',
            'работа', 'работ', 'делали', 'проект', 'проекты', 'аналогичный', 'подобное', 'сайт', 'ближе',
            'покажите', 'покажи', 'ли',
        ]))));
        $cases = [];
        foreach ($rows->fetchAll(PDO::FETCH_COLUMN) as $line) {
            if (!preg_match('~\A- (.+) \[Кейс\]\((/cases/[a-z0-9_-]+/)\)\.?\z~u', $line, $match)) {
                continue;
            }
            $words = array_map([RussianStemmer::class, 'stem'], explode(' ', $this->searchText($match[1])));
            $score = count(array_unique(array_intersect($terms, $words)));
            if ($terms === [] || $score > 0) {
                $cases[$match[2]] = ['summary' => $match[1], 'score' => $score];
            }
        }
        uasort($cases, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_slice($cases, 0, 2, true);
    }

    public function websiteFormatQuestion(string $question): ?string
    {
        $words = explode(' ', $this->searchText($question));
        $siteWords = ['сайт', 'сайта', 'сайты', 'сайтов'];
        $actions = [
            'сделать', 'сделаете', 'сделайте', 'делаете', 'делать',
            'создадите', 'создайте', 'разработаете', 'разработайте', 'можете', 'сможете',
        ];
        $generic = [
            'tilda', ...$siteWords, ...$actions, 'создание', 'разработка', 'нужен', 'нужны',
            'хочу', 'хотим', 'заказать', 'интересует', 'платформа', 'платформе', 'конструктор', 'конструкторе',
        ];
        $unknown = array_values(array_diff($words, $generic));
        $genericRequest = $unknown === [];
        if (count($unknown) === 1 && array_intersect($words, $siteWords)
            && !preg_match('/\b(?:не|без|кроме)\b/iu', $question)) {
            foreach ($actions as $action) {
                if ($this->matchesActionTypo($unknown[0], $action)) {
                    $genericRequest = true;
                    break;
                }
            }
        }
        if ($genericRequest && array_intersect($words, ['tilda', ...$siteWords])) {
            return 'Какой сайт вам нужен — лендинг, корпоративный сайт или интернет-магазин?';
        }

        return null;
    }

    private function matchesActionTypo(string $word, string $action): bool
    {
        if (!preg_match('/^[а-я]{5,10}$/u', $word) || mb_substr($word, 0, 2) !== mb_substr($action, 0, 2)) {
            return false;
        }
        $letters = mb_str_split($word);
        $expected = mb_str_split($action);
        if (count($letters) === count($expected)) {
            $diff = array_keys(array_diff_assoc($letters, $expected));
            return count($diff) === 1 || (count($diff) === 2 && $diff[1] === $diff[0] + 1
                && $letters[$diff[0]] === $expected[$diff[1]] && $letters[$diff[1]] === $expected[$diff[0]]);
        }
        if (abs(count($letters) - count($expected)) !== 1) {
            return false;
        }
        [$shorter, $longer] = count($letters) < count($expected) ? [$letters, $expected] : [$expected, $letters];
        foreach ($longer as $i => $letter) {
            if ($letter !== ($shorter[$i] ?? null)) {
                array_splice($longer, $i, 1);
                return $shorter === $longer;
            }
        }
        return false;
    }

    /** @return list<array{title: string, context: string, score: float}> */
    public function search(string $question, bool $allowSemantic = true): array
    {
        $alternatives = $this->alternativeFragments($question);
        if (count($alternatives) < 2) {
            return $this->rankFragments($question, $allowSemantic);
        }
        return array_values($alternatives);
    }

    /** @return array<string, array> Best matching fragment for each distinct service. */
    private function alternativeFragments(string $question): array
    {
        $separator = preg_match('/\bотлича\p{L}*\b/iu', $question) ? 'от' : 'и|или';
        $question = preg_replace('/^(?:чем отлича(?:ет|ют)ся|в ч[её]м разница между|сравни(?:те)?)\s+/iu', '', trim($question)) ?? $question;
        $parts = preg_split('/\s+(?:' . $separator . ')\s+/iu', $question, Settings::MAX_RESULTS) ?: [];
        if (count($parts) < 2) {
            return [];
        }

        // A single service can otherwise occupy all slots in a comparison.
        $alternatives = [];
        foreach ($parts as $part) {
            if ($this->searchText($part, Settings::GENERIC_TITLE_WORDS) === '') {
                continue;
            }
            $matches = $this->rankFragments($part);
            $topics = $this->serviceTopics($part, $matches);
            if (count($topics) === 1) {
                foreach ($matches as $match) {
                    if (isset($topics[$match['title']])) {
                        $alternatives[$match['title']] = $match + ['alternative' => true];
                        break;
                    }
                }
            }
        }
        return $alternatives;
    }

    private function rankFragments(string $question, bool $allowSemantic = false): array
    {
        $query = $this->expandedQuery($this->serviceQuestion($question));
        if ($query === '' || !is_file($this->indexPath)) {
            return [];
        }

        $search = $this->openSearch($this->indexPath);
        $search->selectIndex(basename($this->indexPath));
        // Read text from the same SQLite connection used for ranking. A rebuild
        // may replace the file while this request still uses the previous index.
        $index = $this->sqliteEngine($search)->index;
        $results = [];
        $mentionsTilda = (bool) preg_match('/\btilda\b/u', $query);
        $asksForBot = preg_match('/\b(?:бот(?:ы|а|ов|ом|е|ам|ами|ах)?|bots?)\b/iu', $question)
            && !preg_match('/\b(?:mini[\h\p{Pd}]*app|мини[\h\p{Pd}]*приложен\p{L}*)\b/iu', $question);
        $isTildaSite = $mentionsTilda
            && preg_match('/\b(?:сайт\p{L}*|лендинг\p{L}*|интернет магазин\p{L}*)\b/u', $query);
        $skipAiSites = $isTildaSite && !preg_match('/\b(?:ии|ai)\b/u', $query);
        if ($isTildaSite) {
            $faq = $index->prepare('SELECT context FROM knowledge_fragments WHERE title = ? ORDER BY id LIMIT 1');
            $faq->execute([Settings::TILDA_SECTION]);
            $context = $faq->fetchColumn();
            if (is_string($context)) {
                $results[] = ['title' => Settings::TILDA_SECTION, 'context' => $context, 'score' => 0.0];
            }
        }

        $statement = $index->prepare('SELECT title, context FROM knowledge_fragments WHERE id = ?');
        // The FAQ already covers the platform. Rank service cards by the task itself.
        $serviceQuery = $results !== [] ? trim(preg_replace('/\btilda\b/u', '', $query) ?? $query) : $query;
        $matches = $search->search($serviceQuery, Settings::MAX_RESULTS + 2);
        $bestScore = (float) reset($matches['docScores']);
        foreach ($matches['ids'] as $id) {
            $score = (float) $matches['docScores'][$id];
            if (count($results) >= Settings::MAX_RESULTS || $score < $bestScore * Settings::MIN_RELATIVE_SCORE) {
                break;
            }
            $statement->execute([$id]);
            $fragment = $statement->fetch(PDO::FETCH_ASSOC);
            if ($fragment !== false) {
                if (($fragment['title'] === Settings::TILDA_SECTION && ($isTildaSite || !$mentionsTilda))
                    || ($skipAiSites && $fragment['title'] === 'Создание сайтов с ИИ')) {
                    continue;
                }
                $service = $this->serviceRecord($index, $fragment['title'], $fragment['context']);
                if ($asksForBot && ($service['url'] ?? null) === Settings::TELEGRAM_MINI_APP_ID) {
                    continue;
                }
                $results[] = [
                    'title' => (string) $fragment['title'],
                    'context' => (string) $fragment['context'],
                    'score' => $score,
                    'service' => $service,
                ];
            }
        }

        if (!$allowSemantic || $mentionsTilda || $asksForBot || ShortAnswer::protectedTopic($question)
            || !$index->query("SELECT 1 FROM sqlite_master WHERE name='knowledge_e5'")->fetchColumn()) {
            return $results;
        }
        $topics = $this->serviceTopics($question, $results);
        if (count($topics) > 1 || (isset($topics[$results[0]['title'] ?? ''])
            && $this->hasRelevantMatch($question, [$results[0]]))) {
            return $results;
        }

        try {
            $encode = $this->embedQuery ?? SemanticSearch::query(...);
            $scores = SemanticSearch::scores($index, $encode($question));
            $semantic = [];
            foreach ($scores as $id => $score) {
                if ($score < SemanticSearch::THRESHOLD || count($semantic) >= Settings::MAX_RESULTS) {
                    break;
                }
                $statement->execute([$id]);
                $fragment = $statement->fetch(PDO::FETCH_ASSOC);
                if (!$fragment || ($semantic && $fragment['title'] !== $semantic[0]['title'])) {
                    continue;
                }
                $service = $this->serviceRecord($index, $fragment['title'], $fragment['context']);
                if ($service !== null) {
                    $semantic[] = $fragment + ['service' => $service, 'score' => $score, 'semantic' => true];
                }
            }
            return $semantic ?: $results;
        } catch (\Throwable) {
            return $results;
        }
    }

    /** @param list<array{title: string, context: string, score: float}> $fragments */
    public function hasRelevantMatch(string $question, array $fragments): bool
    {
        $questionWords = $this->expandedQuery($question, [
            'да', 'нет', 'так', 'можете', 'сможете', 'можешь', 'сможешь', 'могу',
            'хочу', 'хотим', 'делаете', 'занимаетесь', 'сделаете', 'скажите',
            'интересует', 'интересно', 'подскажите', 'поможете', 'подходит',
        ]);
        if ($questionWords === '') {
            return false;
        }

        $terms = array_unique(array_map([RussianStemmer::class, 'stem'], explode(' ', $questionWords)));
        $matchedTitles = [];
        foreach ($fragments as $fragment) {
            $words = explode(' ', $this->searchText($fragment['title'] . ' ' . $fragment['context']));
            $matches = array_intersect($terms, array_map([RussianStemmer::class, 'stem'], $words));
            if (count($matches) >= min(2, count($terms))) {
                return true;
            }

            if (str_contains($fragment['context'], '[Карточка услуги](/services/')) {
                $titleWords = explode(' ', $this->searchText($fragment['title'], Settings::GENERIC_TITLE_WORDS));
                if (array_intersect($terms, array_map([RussianStemmer::class, 'stem'], $titleWords)) !== []) {
                    $matchedTitles[$fragment['title']] = true;
                }
            }
        }

        return count($matchedTitles) === 1;
    }

    /** @var array<string, string> */
    private array $corrections = [];

    private function queryText(string $question, array $extraStopWords = []): string
    {
        $text = $this->searchText($question, $extraStopWords);
        $text = preg_replace('/\bтех ?подд?ержк(?:а|и|е|у|ой|ою)\b/u', 'техническая поддержка', $text);
        $text = preg_replace('/\bпромо(?=стр)/u', 'промо ', $text);
        $targets = [];
        $prefixes = [];
        foreach (Settings::FUZZY_TERMS as $word) {
            $targets[RussianStemmer::stem($word)] = $word;
            $prefixes[mb_substr($word, 0, 2)] = true;
        }
        $search = null;
        $words = explode(' ', $text);
        $checks = 0;
        foreach ($words as $i => $word) {
            if (!isset($prefixes[mb_substr($word, 0, 2)]) || !preg_match('/^[а-я]{5,22}$/u', $word)) {
                continue;
            }
            $stem = RussianStemmer::stem($word);
            if (isset($targets[$stem]) || ++$checks > 8) {
                continue;
            }
            if (!isset($this->corrections[$word]) && is_file($this->indexPath)) {
                if ($search === null) {
                    $search = $this->openSearch($this->indexPath);
                    $search->selectIndex(basename($this->indexPath));
                    $search->setFuzzyDistance(2);
                    $search->setFuzzyMaxExpansions(50);
                }
                $this->corrections[$word] = $this->correctWord($search, $stem, $targets) ?? $word;
            }
            $words[$i] = $this->corrections[$word] ?? $word;
        }
        $text = implode(' ', $words);
        return preg_replace('/\b(?:доработать|доработаете|доработай|дорабатываете|доработаем)\b/u', 'доработка', $text);
    }

    private function correctWord(TNTSearch $search, string $stem, array $targets): ?string
    {
        $candidates = [];
        foreach ($search->fuzzySearch($stem) as $match) {
            $term = $match['term'];
            if ($match['distance'] === 0) {
                return null;
            }
            if (!isset($targets[$term])) {
                continue;
            }
            // TNTSearch counts an adjacent transposition as two edits.
            if ($match['distance'] === 2) {
                $letters = mb_str_split($stem);
                $diff = array_keys(array_diff_assoc($letters, mb_str_split($term)));
                if (count($diff) !== 2 || $diff[1] !== $diff[0] + 1 || mb_strlen($term) !== count($letters)
                    || mb_substr($term, $diff[0], 2) !== $letters[$diff[1]] . $letters[$diff[0]]) {
                    continue;
                }
            }
            $candidates[] = $targets[$term];
        }
        return count($candidates) === 1 ? $candidates[0] : null;
    }

    public function canonicalQuery(string $question): string
    {
        // Check the canonical concept without counting extra ranking hints.
        return preg_replace(
            array_keys(Settings::SERVICE_CONCEPTS),
            array_values(Settings::SERVICE_CONCEPTS),
            $this->queryText($question),
        ) ?? '';
    }

    public function isServiceOverview(string $question, string $title): bool
    {
        if (preg_match('/\b(?:не|без|или|кроме)\b/iu', $question)) {
            return false;
        }
        $ignore = ['разработка', 'создание', 'нужен', 'нужна', 'нужны', 'делаете', 'сделаете',
            'хочу', 'хотим', 'интересует', 'можете', 'сможете', 'можешь', 'сможешь', 'сделать', 'такое'];
        $query = $this->searchText($this->canonicalQuery($question), $ignore);
        $name = $this->searchText($title, $ignore);
        if ($query === '') {
            return false;
        }
        $terms = array_map([RussianStemmer::class, 'stem'], explode(' ', $query));
        $titleTerms = array_map([RussianStemmer::class, 'stem'], explode(' ', $name));
        // A shortened name can omit title words, but must not introduce a new question.
        return $terms === $titleTerms
            || (count(array_unique($terms)) >= 2 && array_diff($terms, $titleTerms) === []);
    }

    /** @param array<int, array{title: string, text: string}> $passages */
    public function hasAnswerEvidence(string $question, array $passages): bool
    {
        if ($passages === []) {
            return false;
        }
        $query = $this->searchText($this->canonicalQuery($question), [
            ...Settings::GENERIC_TITLE_WORDS,
            'нужен', 'нужна', 'нужны', 'хочу', 'хотим', 'интересует', 'заказать',
            'сделать', 'сделаете', 'делаете', 'можете', 'сможете', 'поможете',
            'занимаетесь', 'может', 'умеет', 'можешь', 'сможешь', 'за', 'его', 'ее', 'их', 'он', 'она', 'такое',
        ]);
        if ($query === '') {
            return false;
        }
        $terms = array_unique(array_map([RussianStemmer::class, 'stem'], explode(' ', $query)));
        foreach ($passages as $passage) {
            $title = array_map([RussianStemmer::class, 'stem'], explode(' ', $this->searchText($passage['title'])));
            $details = array_diff($terms, $title);
            if ($details === []) {
                return true;
            }
            // A service name alone cannot support a question about a specific condition.
            $body = array_map([RussianStemmer::class, 'stem'], explode(' ', $this->searchText($passage['text'])));
            $matches = array_intersect($terms, [...$title, ...$body]);
            if (count($matches) >= min(2, count($terms)) && array_intersect($details, $body) !== []) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string, string> Service titles mapped to their canonical URLs. */
    public function serviceTopics(string $question, array $fragments): array
    {
        if (($fragments[0]['alternative'] ?? false) || ($fragments[0]['semantic'] ?? false)) {
            $topics = [];
            foreach ($fragments as $fragment) {
                $topics[$fragment['title']] = $fragment['service']['url'];
            }
            return $topics;
        }
        $query = $this->expandedQuery($this->serviceQuestion($question));
        $terms = array_map([RussianStemmer::class, 'stem'], explode(' ', $query));
        $titles = [];
        $ids = [];
        $exactTitles = [];
        foreach ($fragments as $fragment) {
            if (!isset($fragment['service']['url'])) {
                continue;
            }
            $title = $fragment['title'];
            $ids[$title] = $fragment['service']['url'];
            $allTitleWords = explode(' ', $this->searchText($title));
            if ($terms === array_map([RussianStemmer::class, 'stem'], $allTitleWords)) {
                $exactTitles[$title] = true;
            }
            $titleWords = explode(' ', $this->searchText($title, Settings::GENERIC_TITLE_WORDS));
            $matches = array_unique(array_intersect($terms, array_map([RussianStemmer::class, 'stem'], $titleWords)));
            if ($matches !== []) {
                $titles[$title] = count($matches);
            }
        }

        if ($exactTitles !== []) {
            return array_intersect_key($ids, $exactTitles);
        }

        if ($titles === []) {
            return [];
        }
        if (count($titles) > 1 && preg_match('/\b(?:или|сравн\p{L}*|дешевле|дороже)\b/iu', $question)) {
            return array_intersect_key($ids, $titles);
        }
        $best = max($titles);
        return array_intersect_key($ids, array_filter($titles, static fn(int $score): bool => $score === $best));
    }

    public function serviceTitle(string $id): ?string
    {
        if (!preg_match(Settings::SERVICE_URL, $id) || !is_file($this->indexPath)) {
            return null;
        }

        $index = new PDO('sqlite:' . $this->indexPath);
        if ($this->hasServiceTable($index)) {
            $statement = $index->prepare('SELECT DISTINCT title FROM knowledge_services WHERE url = ? LIMIT 2');
            $statement->execute([$id]);
        } else {
            $statement = $index->prepare('SELECT DISTINCT title FROM knowledge_fragments WHERE instr(context, ?) > 0 LIMIT 2');
            $statement->execute(['[Карточка услуги](' . $id . ')']);
        }
        $titles = $statement->fetchAll(PDO::FETCH_COLUMN);
        return count($titles) === 1 ? $titles[0] : null;
    }

    /** @return array{reply: string, link: array{label: string, href: string}}|null */
    public function questionTemplate(?string $title): ?array
    {
        if ($title === null || !is_file($this->indexPath)) {
            return null;
        }

        $index = new PDO('sqlite:' . $this->indexPath);
        $statement = $index->prepare('SELECT context FROM knowledge_fragments WHERE title = ? AND instr(context, ?) = 1');
        $statement->execute([Settings::TEMPLATE_SECTION, '- **' . $title . '.** ']);
        $context = $statement->fetchColumn();
        if (!is_string($context) || !preg_match('~\A- \*\*[^*]+\*\* (.+) \[([^\]]+)\]\(([^)]+)\)\.\z~u', $context, $parts)
            || ($parts[3] !== '/#project_form' && !preg_match(Settings::SERVICE_URL, $parts[3]))) {
            return null;
        }

        return ['reply' => $parts[1], 'link' => ['label' => $parts[2], 'href' => $parts[3]]];
    }

    public function serviceScope(string $service): ?string
    {
        $index = new PDO('sqlite:' . $this->indexPath);
        $statement = $index->prepare('SELECT context FROM knowledge_fragments WHERE title = ? ORDER BY id');
        $statement->execute([$service]);
        $deliverables = null;
        while (is_string($context = $statement->fetchColumn())) {
            if (preg_match('/\*\*Что входит[^.*\r\n]{0,80}\.\*\* ([^\r\n]+)/u', $context, $parts)) {
                return $parts[1];
            }
            if ($deliverables === null && preg_match('/\*\*Что вы получаете\.\*\* ([^\r\n]+)/u', $context, $parts)) {
                $deliverables = $parts[1];
            }
        }
        return $deliverables;
    }

    /** @return list<array{title: string, context: string, service: array}> */
    public function catalogFragments(?string $serviceTitle = null): array
    {
        if (!is_file($this->indexPath)) {
            return [];
        }

        $index = new PDO('sqlite:' . $this->indexPath);
        $query = $index->prepare('SELECT title, context FROM knowledge_fragments'
            . ($serviceTitle === null ? '' : ' WHERE title = ?') . ' ORDER BY id');
        $query->execute($serviceTitle === null ? [] : [$serviceTitle]);
        $catalog = [];
        while (($fragment = $query->fetch(PDO::FETCH_ASSOC)) !== false) {
            $title = $fragment['title'];
            if (isset($catalog[$title]) || ($service = $this->parseService($fragment['context'])) === null) {
                continue;
            }

            // The first line is the commercial record, repeated in each fragment for the service.
            $lines = explode("\n", $fragment['context']);
            foreach (array_slice($lines, 1) as $line) {
                if ($line !== '' && !str_starts_with($line, '**Уточнение цены.**')) {
                    $catalog[$title] = [
                        'title' => $title,
                        'context' => $line,
                        'service' => $service,
                    ];
                    break;
                }
            }
        }

        return array_values($catalog);
    }

    /** @return list<array{title: string, context: string, score: float}> */
    public function followUpFragments(string $question, string $id, string $service, bool $allowKeywordMatch = true): array
    {
        $question = trim(mb_strtolower($question, 'UTF-8'), " \t\r\n?!.,");
        if (!is_file($this->indexPath)) {
            return [];
        }
        $shortFollowUp = preg_match('/\A(?:(?:а|ну|так|и)\s+)*(?:
            сколько\s+(?:это\s+)?стоит | (?:что\s+)?по\s+(?:цене|стоимости|сроку|срокам)
            | (?:какая\s+)?(?:цена|стоимость) | какой\s+бюджет
            | (?:цена|стоимость)\s+и\s+сроки? | сроки?\s+и\s+(?:цена|стоимость)
            | (?:цена|стоимость)\s+(?:в\s+(?:месяц|год|неделю)|ежемесячно|ежегодно|разово)
            | (?:какие\s+)?сроки | (?:какой\s+)?срок | как\s+быстро
            | сколько\s+(?:по\s+)?времени(?:\s+(?:это\s+)?займ[её]т)? | как\s+долго(?:\s+займ[её]т)?
            | что\s+(?:(?:сюда\s+)?входит(?:\s+в\s+цену|\s+в\s+стоимость)?|включено)
            | (?:можно\s+)?ссылку | где\s+посмотреть
            | (?:он\s+должен\s+|чтобы\s+)?(?:принимать|собирать)\s+заявки
        )\z/ux', $question);
        if (!$shortFollowUp && !$allowKeywordMatch) {
            return [];
        }
        $asksScope = (bool) preg_match('/\bчто\s+(?:сюда\s+)?входит\b/u', $question);

        $index = new PDO('sqlite:' . $this->indexPath);
        $statement = $index->prepare('SELECT context FROM knowledge_fragments WHERE title = ? ORDER BY id');
        $statement->execute([$service]);
        $terms = array_map([RussianStemmer::class, 'stem'], explode(' ', $this->searchText($question)));
        $fragments = [];
        while (is_string($context = $statement->fetchColumn())) {
            $record = $this->serviceRecord($index, $service, $context);
            if (($record['url'] ?? null) !== $id) {
                continue;
            }
            $words = array_map([RussianStemmer::class, 'stem'], explode(' ', $this->searchText($context)));
            $score = count(array_unique(array_intersect($terms, $words)));
            if ($asksScope && preg_match('/\*\*Что (?:входит в работу|вы получаете)\.\*\*/u', $context)) {
                $score += 10;
            }
            $fragments[] = [
                'title' => $service,
                'context' => $context,
                'score' => (float) $score,
                'service' => $record,
            ];
        }
        usort($fragments, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);

        $top = array_slice($fragments, 0, Settings::MAX_RESULTS);
        return $shortFollowUp || $this->hasRelevantMatch($question, $top) ? $top : [];
    }

    /** @param list<array{title: string, text: string, context: string}> $fragments */
    private function buildIndex(string $path, array $fragments): void
    {
        $source = new PDO('sqlite::memory:');
        $source->exec('CREATE TABLE documents (id INTEGER PRIMARY KEY, title TEXT NOT NULL, content TEXT NOT NULL)');
        $addDocument = $source->prepare('INSERT INTO documents VALUES (?, ?, ?)');
        foreach ($fragments as $id => $fragment) {
            if ($fragment['title'] === Settings::TEMPLATE_SECTION) {
                continue;
            }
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
        $index->exec('CREATE TABLE knowledge_services (
            title TEXT PRIMARY KEY, url TEXT NOT NULL, price_rub INTEGER, price_from INTEGER NOT NULL,
            billing_period TEXT, duration TEXT, price_status TEXT NOT NULL
        )');
        $addFragment = $index->prepare('INSERT INTO knowledge_fragments VALUES (?, ?, ?)');
        $addService = $index->prepare('INSERT INTO knowledge_services VALUES (?, ?, ?, ?, ?, ?, ?)');
        $indexedServices = [];
        foreach ($fragments as $id => $fragment) {
            $title = $fragment['title'];
            $addFragment->execute([$id, $title, $fragment['context']]);
            if (!isset($indexedServices[$title]) && ($service = $this->parseService($fragment['context'])) !== null) {
                $addService->execute([$title, ...array_values($service)]);
                $indexedServices[$title] = true;
            }
        }
        $index->commit();
    }

    private function serviceRecord(PDO $index, string $title, string $context): ?array
    {
        if (!$this->hasServiceTable($index)) {
            return $this->parseService($context);
        }

        $record = $index->prepare('SELECT url, price_rub, price_from, billing_period, duration, price_status
            FROM knowledge_services WHERE title = ?');
        $record->execute([$title]);
        return $record->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function hasServiceTable(PDO $index): bool
    {
        return $index->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'knowledge_services'")->fetchColumn() !== false;
    }

    private function parseService(string $context): ?array
    {
        $header = explode("\n", $context, 2)[0];
        if (!preg_match('~\[Карточка услуги\]\(([^)]+)\)~u', $header, $link)
            || !preg_match(Settings::SERVICE_URL, $link[1])) {
            return null;
        }

        $hasPrice = preg_match('/^\*\*(?:Цена на странице|Актуальная цена) — (от )?([0-9][0-9\h]*)\h*₽(?:\h+([^.*]+))?\.\*\*/u', $header, $price);
        $amount = $hasPrice ? (int) preg_replace('/\h+/u', '', $price[2]) : null;
        $status = str_contains($context, '**Уточнение цены.**') ? 'conflict'
            : ($amount > 1 ? 'published' : 'by_agreement');

        preg_match('/Опубликованный срок — ([^.\n]+)\./u', $header, $duration);
        return [
            'url' => $link[1],
            'price_rub' => $status === 'published' ? $amount : null,
            'price_from' => (int) !empty($price[1]),
            'billing_period' => $status === 'published' && isset($price[3]) ? trim($price[3]) : null,
            'duration' => $duration[1] ?? null,
            'price_status' => $status,
        ];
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
        $sections = preg_split('/^#{2,4} +(.+)$/m', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $fragments = [];
        for ($offset = 1; $offset + 1 < count($sections); $offset += 2) {
            $title = trim($sections[$offset]);
            if (in_array($title, ['Как отвечать о стоимости и сроках', 'Каталог услуг'], true)) {
                continue;
            }

            $body = trim($sections[$offset + 1]);
            $paragraphs = preg_split('/\R\h*\R|\R(?=- )/u', $body, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $commercial = preg_match('/^\*\*(?:Цена на странице|Актуальная цена|Стоимость уточняется)/u', $body)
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

    /** @param list<string> $extraStopWords */
    private function expandedQuery(string $question, array $extraStopWords = []): string
    {
        $text = $this->queryText($question, $extraStopWords);
        $query = $text;
        foreach (Settings::SERVICE_CONCEPTS as $pattern => $terms) {
            if (preg_match($pattern, $text)) {
                $query .= ' ' . $terms;
                // Prefer the introductory landing-page passage for paraphrases.
                if ($terms === 'лендинг') {
                    $query .= ' промо';
                }
            }
        }
        return $query;
    }

    private function serviceQuestion(string $question): string
    {
        return preg_replace(
            '/\b(сколько\h+(?:это\h+)?стоит)\h+(?:создать|сделать|заказать|разработать|нарисовать|подготовить)\b/iu',
            '$1',
            $question,
        ) ?? $question;
    }

    /** @param list<string> $extraStopWords */
    private function searchText(string $text, array $extraStopWords = []): string
    {
        $text = preg_replace('/\]\([^\n)]*\)/u', ' ', $text) ?? '';
        $text = str_replace('ё', 'е', mb_strtolower($text, 'UTF-8'));
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_map(static fn(string $word): string => Settings::SEARCH_ALIASES[$word] ?? $word, $tokens);
        return implode(' ', array_diff($tokens, Settings::STOP_WORDS, $extraStopWords));
    }
}
