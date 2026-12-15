<?php

namespace App\Service\Scanner;

class CssPatternDetector
{
    public function detect(array $cssBlocks): array
    {
        $indicators = [];

        foreach ($cssBlocks as $block) {
            $css = $block['content'] ?? '';

            if (!is_string($css) || trim($css) === '') {
                continue;
            }

            // Opacità molto bassa
            if (
                preg_match_all(
                    '/opacity\s*:\s*(0(?:\.\d+)?)/i',
                    $css,
                    $matches
                )
            ) {
                foreach ($matches[1] as $value) {
                    if ((float) $value <= 0.3) {
                        $indicators[] = [
                            'type' => 'low_opacity',
                            'value' => $value,
                            'source' => $block['source'] ?? 'unknown',
                            'description' => 'Elemento con opacità molto bassa.',
                        ];
                    }
                }
            }

            // Elementi nascosti tramite display
            if (
                preg_match_all(
                    '/display\s*:\s*none\b/i',
                    $css,
                    $matches
                )
            ) {
                foreach ($matches[0] as $match) {
                    $indicators[] = [
                        'type' => 'display_none',
                        'value' => trim($match),
                        'source' => $block['source'] ?? 'unknown',
                        'description' => 'Elemento nascosto tramite display: none.',
                    ];
                }
            }

            // Elementi nascosti tramite visibility
            if (
                preg_match_all(
                    '/visibility\s*:\s*hidden\b/i',
                    $css,
                    $matches
                )
            ) {
                foreach ($matches[0] as $match) {
                    $indicators[] = [
                        'type' => 'visibility_hidden',
                        'value' => trim($match),
                        'source' => $block['source'] ?? 'unknown',
                        'description' => 'Elemento nascosto tramite visibility: hidden.',
                    ];
                }
            }

            // Testo con dimensione molto piccola
            if (
                preg_match_all(
                    '/font-size\s*:\s*(\d+(?:\.\d+)?)(px|rem|em)/i',
                    $css,
                    $matches,
                    PREG_SET_ORDER
                )
            ) {
                foreach ($matches as $match) {
                    $size = (float) $match[1];
                    $unit = strtolower($match[2]);

                    if ($unit === 'px' && $size <= 10) {
                        $indicators[] = [
                            'type' => 'small_font',
                            'value' => $match[0],
                            'source' => $block['source'] ?? 'unknown',
                            'description' => 'Testo con dimensione molto piccola.',
                        ];
                    }
                }
            }
        }

        return $indicators;
    }
}
