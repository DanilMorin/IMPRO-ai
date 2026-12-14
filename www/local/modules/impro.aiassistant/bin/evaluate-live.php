<?php

use Alver\Impro\AiAssistant\Assistant;
use Alver\Impro\AiAssistant\KnowledgeSearch;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
if ($argc !== 2 || $argv[1] !== '--live') {
    fwrite(STDERR, "Usage: php evaluate-live.php --live (sends synthetic questions to Yandex AI Studio)\n");
    exit(2);
}

require_once dirname(__DIR__, 4) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/src/KnowledgeSearch.php';
require_once dirname(__DIR__) . '/src/Assistant.php';

$path = tempnam(sys_get_temp_dir(), 'impro-knowledge-live-');
if ($path === false) {
    fwrite(STDERR, "Could not create a temporary knowledge index.\n");
    exit(1);
}

try {
    $markdown = file_get_contents(dirname(__DIR__, 5) . '/knowledge-base.md');
    if ($markdown === false || !mb_check_encoding($markdown, 'UTF-8')) {
        throw new RuntimeException('Could not read the knowledge base as UTF-8.');
    }
    $knowledge = new KnowledgeSearch($path);
    $knowledge->rebuild($markdown);
    $assistant = new Assistant($knowledge);
    $cases = [
        [
            'name' => 'short comparison with two sources',
            'question' => 'Чем отличается лендинг от корпоративного сайта?',
            'model' => true,
            'contains' => ['лендинг', 'корпоративн'],
            'links' => ['/services/web/landing/', '/services/web/corpoarate/'],
            'topic' => null,
        ],
        [
            'name' => 'landing page paraphrase',
            'question' => 'Нужна промостраница',
            'model' => false,
            'contains' => ['лендинг'],
            'link' => '/services/web/landing/',
        ],
        [
            'name' => 'support timing after landing inquiry',
            'question' => 'Как долго вы поддерживаете сайт после запуска?',
            'previous' => '/services/web/landing/',
            'model' => false,
            'contains' => ['срок поддержки', 'менеджер'],
            'omits' => ['от 1 месяца', 'Разработка лендинга'],
            'topic' => null,
        ],
        [
            'name' => 'switch from landing to bot',
            'question' => 'Бот в Telegram может собирать заявки клиентов?',
            'previous' => '/services/web/landing/',
            'model' => true,
            'contains' => ['заявк', 'Telegram'],
            'link' => '/services/bots/chat-bots/',
            'topic' => '/services/bots/chat-bots/',
        ],
        [
            'name' => 'two questions about a bot',
            'question' => 'Бот в Telegram умеет принимать заявки? Может ли он передавать их сотруднику?',
            'previous' => '/services/bots/chat-bots/',
            'model' => true,
            'contains' => ['принимать заявки', 'передавать их сотруднику'],
            'link' => '/services/bots/chat-bots/',
        ],
        [
            'name' => 'unpublished contractual term',
            'question' => 'Какая неустойка за просрочку изготовления лендинга прописана в договоре?',
            'model' => false,
            'contains' => ['На этот вопрос у меня пока нет точного ответа.'],
            'omits' => ['74 600 ₽', 'от 1 месяца'],
        ],
    ];

    $failures = $modelCalls = 0;
    foreach ($cases as $case) {
        $result = $assistant->evaluateLiveTurn($case['question'], $case['previous'] ?? null);
        $answer = $result['answer'];
        $reply = $answer['reply'];
        $modelCalls += (int) $result['modelCalled'];
        $passed = $result['modelCalled'] === $case['model']
            && (!$case['model'] || $result['modelAccepted'])
            && (!isset($case['links']) || array_diff($case['links'], array_column($answer['links'] ?? [], 'href')) === [])
            && (!isset($case['link']) || ($answer['link']['href'] ?? null) === $case['link'])
            && (!array_key_exists('topic', $case) || ($answer['serviceId'] ?? null) === $case['topic']);
        foreach ($case['contains'] as $phrase) {
            $passed = (mb_stripos($reply, $phrase, 0, 'UTF-8') !== false) && $passed;
        }
        foreach ($case['omits'] ?? [] as $phrase) {
            $passed = (mb_stripos($reply, $phrase, 0, 'UTF-8') === false) && $passed;
        }
        $failures += (int) !$passed;
        printf("%s %s [%s]\n", $passed ? 'PASS' : 'FAIL', $case['name'],
            $result['modelCalled'] ? ($result['modelAccepted'] ? 'live' : 'invalid model response') : 'local');
        if (!$passed) {
            echo json_encode($answer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
        }
    }
    printf("Live evaluation: %d/%d passed, %d model calls.\n", count($cases) - $failures, count($cases), $modelCalls);
    $exitCode = $failures === 0 ? 0 : 1;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    unlink($path);
}
exit($exitCode);
