<?php

namespace App\Service\Scanner;

use App\Repository\DetectionRuleRepository;
use Psr\Log\LoggerInterface;

class SemanticPatternDetector
{
    public function __construct(
        private EmbeddingService $embeddingService,
        private DetectionRuleRepository $detectionRuleRepository,
        private LoggerInterface $logger,
        private float $defaultThreshold = 0.65
    ) {}

    public function detect(string|array $input, ?float $threshold = null): array
    {
        $threshold ??= $this->defaultThreshold;
        $threshold = max(0.0, min(1.0, $threshold));

        $blocks = $this->prepareBlocks($input);
        if ($blocks === []) {
            return [];
        }

        $rules = $this->detectionRuleRepository->findSemanticRules();
        $references = [];
        $ruleMap = [];

        foreach ($rules as $rule) {
            // La condizione descrive il fenomeno e viene confrontata
            // anche quando la regola contiene esempi specifici.
            $condition = trim((string) $rule->getDetectionCondition());
            if ($condition !== '') {
                $references[] = $condition;
                $ruleMap[] = [
                    'ruleEntity' => $rule,
                    'text' => $condition,
                    'type' => 'condition',
                ];
            }

            foreach ($rule->getExpressions() as $expression) {
                if (!is_string($expression) || trim($expression) === '') {
                    continue;
                }

                $expression = trim($expression);
                $references[] = $expression;
                $ruleMap[] = [
                    'ruleEntity' => $rule,
                    'text' => $expression,
                    'type' => 'expression',
                ];
            }
        }

        if ($references === []) {
            return [];
        }

        try {
            $sentenceEmbeddings = $this->embeddingService->generateMany(
                array_column($blocks, 'text')
            );
            $referenceEmbeddings = $this->embeddingService->generateMany($references);
        } catch (\Throwable $exception) {
            $this->logger->error('Errore durante la generazione degli embedding.', [
                'exception' => $exception->getMessage(),
            ]);
            throw $exception;
        }

        $bestMatches = [];

        foreach ($sentenceEmbeddings as $blockIndex => $sentenceVector) {
            if (!isset($blocks[$blockIndex])) {
                continue;
            }

            foreach ($referenceEmbeddings as $referenceIndex => $referenceVector) {
                if (!isset($ruleMap[$referenceIndex])) {
                    continue;
                }

                $similarity = $this->cosineSimilarity($sentenceVector, $referenceVector);
                if ($similarity < $threshold) {
                    continue;
                }

                $rule = $ruleMap[$referenceIndex]['ruleEntity'];
                $key = $blockIndex . '_' . spl_object_id($rule);

                $match = [
                    'rule' => $rule->getName(),
                    'ruleEntity' => $rule,
                    'reference' => $ruleMap[$referenceIndex]['text'],
                    'referenceType' => $ruleMap[$referenceIndex]['type'],
                    'sentence' => $blocks[$blockIndex]['text'],
                    'similarity' => round($similarity, 4),
                    'color' => $this->getColor($similarity),
                    'level' => $this->getLevel($similarity),
                    'blockIndex' => $blockIndex,
                    'tag' => $blocks[$blockIndex]['tag'] ?? null,
                ];

                if (
                    !isset($bestMatches[$key])
                    || $similarity > $bestMatches[$key]['similarity']
                ) {
                    $bestMatches[$key] = $match;
                }
            }
        }

        $matches = array_values($bestMatches);
        usort($matches, static fn ($a, $b) => $b['similarity'] <=> $a['similarity']);

        return $matches;
    }

    private function prepareBlocks(string|array $input): array
    {
        if (is_string($input)) {
            $sentences = preg_split('/(?<=[.!?])\s+/u', $input, -1, PREG_SPLIT_NO_EMPTY);

            return array_map(
                static fn ($sentence) => ['text' => trim($sentence), 'tag' => null],
                array_filter(
                    $sentences,
                    static fn ($sentence) => mb_strlen(trim($sentence)) >= 20
                )
            );
        }

        $blocks = [];
        foreach ($input as $block) {
            if (!is_array($block) || !isset($block['text'])) {
                continue;
            }

            $text = trim((string) $block['text']);
            if (mb_strlen($text) < 20) {
                continue;
            }

            $blocks[] = [
                'text' => $text,
                'tag' => $block['tag'] ?? null,
            ];
        }

        return $blocks;
    }

    private function getColor(float $similarity): string
    {
        if ($similarity >= 0.80) {
            return 'red';
        }
        if ($similarity >= 0.65) {
            return 'orange';
        }
        if ($similarity >= 0.50) {
            return 'yellow';
        }

        return 'green';
    }

    private function getLevel(float $similarity): string
    {
        if ($similarity >= 0.80) {
            return 'very_high';
        }
        if ($similarity >= 0.65) {
            return 'high';
        }
        if ($similarity >= 0.50) {
            return 'moderate';
        }

        return 'low';
    }

    private function cosineSimilarity(array $a, array $b): float
    {
        if (count($a) !== count($b) || $a === [] || $b === []) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $index => $value) {
            $dotProduct += $value * $b[$index];
            $normA += $value * $value;
            $normB += $b[$index] * $b[$index];
        }

        if ($normA == 0.0 || $normB == 0.0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }
}
