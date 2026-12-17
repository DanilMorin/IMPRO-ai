<?php

use Alver\Impro\AiAssistant\KnowledgeSearch;
use Alver\Impro\AiAssistant\SemanticSearch;
use Alver\Impro\AiAssistant\Assistant;

if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__);
$web = require __DIR__ . '/web-root.php';
require_once $web . '/vendor/autoload.php';
require_once $web . '/local/modules/impro.aiassistant/src/KnowledgeSearch.php';
require_once $web . '/local/modules/impro.aiassistant/src/SemanticSearch.php';
$path = realpath($argv[1] ?? $web . '/bitrix/php_interface/impro-ai-knowledge.sqlite');
if (!$path) {
    throw new RuntimeException('Run semantic/build.php first');
}
$index = new PDO('sqlite:' . $path);
require __DIR__ . '/model.php';
require_once $web . '/local/modules/impro.aiassistant/bin/evaluate-knowledge.php';
$search = new KnowledgeSearch($path, encodeQuery(...));
$assistant = new Assistant($search);

$cases = [
    'Техническая поддержка сайта' => 'поддержка|сопровождение',
    'Техподдержка сайта' => 'поддержка|сопровождение',
    'Тех. поддержка сайта' => 'поддержка|сопровождение',
    'Техподержка сайта' => 'поддержка|сопровождение',
    'Техническое обслуживание сайта' => 'поддержка|сопровождение',
    'Кто занимается обслуживанием сайта?' => 'поддержка|сопровождение|Администрирование',
    'Technical support for the website' => 'поддержка|сопровождение',
    'Tech support for the website' => 'поддержка|сопровождение',
    'Who is responsible for website maintenance?' => 'поддержка|сопровождение|Администрирование',
    'Technical maintenance of the website' => 'поддержка|сопровождение',
    'Technical support website' => 'поддержка|сопровождение',
    'Website maintenance' => 'поддержка|сопровождение',
    'Кто отвечает за обслуживание сайта?' => 'поддержка|сопровождение|Администрирование',
    'Кто отвечает за техническую поддержку сайта?' => 'поддержка|сопровождение',
    'Хочу принимать оплату картами' => 'эквайринг',
    'Страницы грузятся очень медленно' => 'Ускорение',
    'Как переехать на другой сервер?' => 'Перенос',
    'Нужен фирменный знак' => 'логотип|фирменного',
    'Какой прогноз погоды на завтра?' => null,
    'Как приготовить борщ?' => null,
    'Ремонтируете холодильники?' => null,
    'Сколько спутников у Марса?' => null,
    'Есть ли вакансии бухгалтера?' => null,
    'Как оформить ипотеку?' => null,
    'Где скачать драйвер принтера?' => null,
    'Как восстановить пароль от Госуслуг?' => null,
    'Оказываете ли ветеринарную помощь?' => null,
];
$titles = $index->query('SELECT id, title FROM knowledge_fragments')->fetchAll(PDO::FETCH_KEY_PAIR);
$negative = $positive = [];
$failures = 0;
$unavailable = new KnowledgeSearch($path, static fn() => throw new RuntimeException('Model unavailable'));
$fallbackQuestion = 'Tech support for the website';
if ($unavailable->search($fallbackQuestion) !== $search->search($fallbackQuestion, false)) {
    throw new RuntimeException('TNTSearch fallback failed');
}
foreach ($cases as $question => $expected) {
    $scores = SemanticSearch::scores($index, encodeQuery($question));
    $best = reset($scores);
    $title = $titles[key($scores)];
    $correct = $expected && preg_match("~$expected~iu", $title);
    if ($correct) {
        $positive[] = $best;
    } else {
        $negative[] = $best;
    }
    $results = $search->search($question);
    $first = $results[0] ?? [];
    $passed = $expected === null
        ? $best < SemanticSearch::THRESHOLD && empty($first['semantic'])
        : $correct && $best >= SemanticSearch::THRESHOLD && preg_match("~$expected~iu", $first['title'] ?? '');
    if ($passed && !empty($first['semantic'])) {
        $reply = $assistant->replay($question, null, '{"action":"answer","passages":[1]}');
        $passed = ($reply['serviceId'] ?? null) === $first['service']['url'] && count($results) <= 3;
    }
    if ($expected === null) {
        $passed = $passed && $assistant->replay($question, null) !== null;
    }
    $failures += (int) !$passed;
    printf("%.6f %s %s | %s\n", $best, $passed ? 'OK' : 'FAIL', $question, $title);
}
printf("Max negative %.6f, min correct %.6f, midpoint %.6f, failures %d\n",
    max($negative), min($positive), (max($negative) + min($positive)) / 2, $failures);
$regression = evaluateKnowledge($root . '/knowledge-base.md', $search);
exit($failures || $regression ? 1 : 0);
