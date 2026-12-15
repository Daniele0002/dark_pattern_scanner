<?php

namespace App\Service\Scanner;

use Symfony\Component\DomCrawler\Crawler;

class DOMIndicatorDetector
{
    /**
     * Pesi iniziali degli indizi DOM.
     * Sono valori euristici da calibrare sui test.
     */
    private const ATTRIBUTE_WEIGHTS = [
        'class' => 0.45,
        'id' => 0.50,
        'data' => 0.60,
        'aria' => 0.35,
        'name' => 0.30,
        'role' => 0.20,
    ];

    /**
     * Indicatori associati a possibili Dark Pattern.
     */
    private const INDICATORS = [
        'Urgency' => [
            'keywords' => [
                'urgent',
                'urgency',
                'countdown',
                'timer',
                'deadline',
                'limited-time',
                'flash-sale',
                'time-limit',
            ],
            'weight' => 0.65,
        ],

        'Scarcity' => [
            'keywords' => [
                'scarcity',
                'limited-stock',
                'low-stock',
                'stock-alert',
                'last-items',
                'few-left',
                'inventory',
                'availability',
            ],
            'weight' => 0.65,
        ],

        'Social Proof' => [
            'keywords' => [
                'social-proof',
                'popular',
                'bestseller',
                'trending',
                'people-viewing',
                'people-buying',
                'activity',
                'recent-purchase',
            ],
            'weight' => 0.55,
        ],

        'Misdirection' => [
            'keywords' => [
                'misdirection',
                'deceptive',
                'confusing',
                'trick',
                'hidden-option',
            ],
            'weight' => 0.50,
        ],

        'Obstruction' => [
            'keywords' => [
                'obstruction',
                'cancel-block',
                'hard-to-cancel',
                'unsubscribe',
            ],
            'weight' => 0.50,
        ],

        'Forced Action' => [
            'keywords' => [
                'forced-action',
                'mandatory-signup',
                'required-registration',
                'force-account',
            ],
            'weight' => 0.50,
        ],
    ];

    public function detect(string $html): array
    {
        $crawler = new Crawler($html);
        $results = [];

        $crawler->filter('body *')->each(
            function (Crawler $node) use (&$results): void {
                $element = $node->getNode(0);

                if (!$element instanceof \DOMElement) {
                    return;
                }

                $signals = [];
                $attributes = [];

                foreach ($element->attributes as $attribute) {
                    $name = strtolower($attribute->name);
                    $value = trim($attribute->value);

                    // The attribute name itself can identify a timer, even
                    // when its value is empty (for example data-countdown).
                    if (in_array($name, ['data-countdown', 'data-timer'], true)) {
                        $signals[] = [
                            'pattern' => 'Urgency',
                            'source' => $name,
                            'value' => $value,
                            'keyword' => $name,
                            'weight' => 0.85,
                        ];
                    }

                    if ($value === '') {
                        continue;
                    }

                    $attributes[$name] = $value;

                    $attributeType = $this->getAttributeType($name);

                    if ($attributeType === null) {
                        continue;
                    }

                    $baseWeight = self::ATTRIBUTE_WEIGHTS[$attributeType];

                    foreach (self::INDICATORS as $pattern => $config) {
                        foreach ($config['keywords'] as $keyword) {
                            if (
                                preg_match(
                                    '/(?<![a-z0-9])'
                                        . preg_quote($keyword, '/')
                                        . '(?![a-z0-9])/i',
                                    $value
                                )
                            ) {
                                $signals[] = [
                                    'pattern' => $pattern,
                                    'source' => $name,
                                    'value' => $value,
                                    'keyword' => $keyword,
                                    'weight' => min(
                                        1.0,
                                        $baseWeight * $config['weight']
                                    ),
                                ];

                                break;
                            }
                        }
                    }
                }

                $text = trim(
                    preg_replace(
                        '/\s+/u',
                        ' ',
                        $element->textContent
                    )
                );

                // Numeric times are useful evidence only when the element or
                // its immediate parent supplies timer/expiry context.
                if (preg_match('/(?<!\d)(?:\d{1,2}:)?\d{1,2}:\d{2}(?!\d)/', $text, $timeMatch)) {
                    $timeIsInsideChild = false;
                    foreach ($element->childNodes as $child) {
                        if (
                            $child instanceof \DOMElement
                            && preg_match(
                                '/' . preg_quote($timeMatch[0], '/') . '/',
                                $child->textContent
                            )
                        ) {
                            $timeIsInsideChild = true;
                            break;
                        }
                    }

                    $parentText = $element->parentNode?->textContent ?? '';
                    $context = mb_strtolower($text . ' ' . $parentText);
                    $hasTimerContext = preg_match(
                        '/\b(countdown|timer|remaining|time left|expires?|deadline|scade|scadenza|tempo rimanente|tempo rimasto|offerta|promozione)\b/u',
                        $context
                    );

                    if ($hasTimerContext && !$timeIsInsideChild) {
                        $signals[] = [
                            'pattern' => 'Urgency',
                            'source' => 'text',
                            'value' => $timeMatch[0],
                            'keyword' => 'countdown-time',
                            'weight' => 0.85,
                        ];
                    }
                }

                if (empty($signals)) {
                    return;
                }

                /*
                 * Evita accumulare più volte lo stesso pattern
                 * sul medesimo elemento.
                 */
                $patternScores = [];

                foreach ($signals as $signal) {
                    $pattern = $signal['pattern'];

                    $patternScores[$pattern] = max(
                        $patternScores[$pattern] ?? 0,
                        $signal['weight']
                    );
                }

                foreach ($patternScores as $pattern => $score) {
                    $results[] = [
                        'pattern' => $pattern,
                        'score' => round($score, 3),
                        'element' => strtolower($element->tagName),
                        'text' => mb_substr($text, 0, 500),
                        'attributes' => $attributes,
                        'signals' => array_values(
                            array_filter(
                                $signals,
                                fn(array $signal): bool =>
                                $signal['pattern'] === $pattern
                            )
                        ),
                    ];
                }
            }
        );

        return $results;
    }

    private function getAttributeType(string $name): ?string
    {
        if ($name === 'class') {
            return 'class';
        }

        if ($name === 'id') {
            return 'id';
        }

        if (str_starts_with($name, 'data-')) {
            return 'data';
        }

        if (str_starts_with($name, 'aria-')) {
            return 'aria';
        }

        if ($name === 'name') {
            return 'name';
        }

        if ($name === 'role') {
            return 'role';
        }

        return null;
    }
}
