<?php

use Alver\Impro\AiAssistant\Assistant;
use Alver\Impro\AiAssistant\KnowledgeSearch;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/Assistant.php';

function evaluateKnowledge(string $source, ?KnowledgeSearch $search = null): int
{
    $markdown = file_get_contents($source);
    if ($markdown === false || !mb_check_encoding($markdown, 'UTF-8')) {
        throw new RuntimeException('Could not read the knowledge base as UTF-8.');
    }

    $cases = json_decode(file_get_contents(__DIR__ . '/knowledge-evaluation.json'), true, flags: JSON_THROW_ON_ERROR);
    $path = tempnam(sys_get_temp_dir(), 'impro-knowledge-');
    if ($path === false) {
        throw new RuntimeException('Could not create a temporary knowledge index.');
    }

    try {
        if ($search === null) {
            $search = new KnowledgeSearch($path);
            $search->rebuild($markdown);
        }
        $assistant = new Assistant($search);
        $rankingCases = $answerCases = $passedAnswers = $misses = 0;
        $totalRecall = $totalReciprocalRank = $totalNdcg = 0.0;

        foreach ($cases as $case) {
            $question = $case['question'];
            if (isset($case['relevant'])) {
                $rankingCases++;
                $ranked = array_slice(array_column($search->search($question), 'title'), 0, 3);
                $seen = [];
                $dcg = $reciprocalRank = 0.0;
                foreach ($ranked as $index => $title) {
                    if (in_array($title, $case['relevant'], true) && !isset($seen[$title])) {
                        $seen[$title] = true;
                        $dcg += 1 / log($index + 2, 2);
                        $reciprocalRank = $reciprocalRank ?: 1 / ($index + 1);
                    }
                }
                $idealDcg = 0.0;
                for ($rank = 1; $rank <= min(3, count($case['relevant'])); $rank++) {
                    $idealDcg += 1 / log($rank + 1, 2);
                }
                $totalRecall += count($seen) / count($case['relevant']);
                $totalReciprocalRank += $reciprocalRank;
                $totalNdcg += $dcg / $idealDcg;
                $missing = array_diff($case['relevant'], array_keys($seen));
                if ($missing !== []) {
                    if ($seen === []) {
                        $misses++;
                    }
                    printf("%s retrieval %s | missing: %s\n",
                        $seen === [] ? 'MISS' : 'PARTIAL', $question, implode(' | ', $missing));
                }
            }

            if (!isset($case['answer'])) {
                continue;
            }
            $answerCases++;
            $expected = $case['answer'];
            $selection = isset($case['selection']) ? json_encode($case['selection'], JSON_THROW_ON_ERROR) : null;
            $answer = $assistant->replay($question, $case['previousServiceId'] ?? null, $selection, $case['pageServiceId'] ?? null);
            $reply = $answer['reply'] ?? '';
            $passed = $answer !== null && ($answer['link']['href'] ?? null) === ($expected['href'] ?? null)
                && array_column($answer['links'] ?? [], 'href') === ($expected['hrefs'] ?? [])
                && ($answer['serviceId'] ?? null) === ($expected['serviceId'] ?? null);
            foreach ($expected['contains'] as $phrase) {
                $passed = str_contains($reply, $phrase) && $passed;
            }
            foreach ($expected['omits'] ?? [] as $phrase) {
                $passed = !str_contains($reply, $phrase) && $passed;
            }
            foreach ($expected['evidence'] ?? [] as $phrase) {
                $passed = str_contains($markdown, $phrase) && $passed;
            }
            if ($passed) {
                $passedAnswers++;
            } else {
                printf("FAIL answer %s | %s\n", $question, json_encode($answer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            }
        }

        printf("Retrieval (%d): Recall@3 %.3f, MRR@3 %.3f, nDCG@3 %.3f\n", $rankingCases,
            $totalRecall / $rankingCases, $totalReciprocalRank / $rankingCases, $totalNdcg / $rankingCases);
        printf("Grounded answers: %d/%d\n", $passedAnswers, $answerCases);
        return $misses === 0 && $passedAnswers === $answerCases ? 0 : 1;
    } finally {
        unlink($path);
    }
}
