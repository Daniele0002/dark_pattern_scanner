<?php

namespace App\Service\Scanner;

use Symfony\Component\DomCrawler\Crawler;

class HTMLAnalyzer
{
    public function extractText(string $html): string
    {
        $crawler = new Crawler($html);

        $this->removeUnwantedElements($crawler);

        return trim($crawler->text());
    }

    public function extractTextBlocks(string $html): array
    {
        $crawler = new Crawler($html);

        $this->removeUnwantedElements($crawler);

        $blocks = [];

        $selector = implode(',', [
            'p',
            'div',
            'article',
            'section',
            'li',
            'h1',
            'h2',
            'h3',
            'h4',
            'h5',
            'h6',
            'button',
            'a',
            'label',
            'blockquote',
            'span',
            'strong',
            'em',
            'small'
        ]);

        $crawler->filter($selector)->each(
            function (Crawler $node) use (&$blocks) {

                $element = $node->getNode(0);

                if (!$element instanceof \DOMElement) {
                    return;
                }

                // Evitiamo i contenitori che includono
                // altri blocchi testuali.
                $hasNestedBlock = false;

                foreach ($element->childNodes as $child) {

                    if (!$child instanceof \DOMElement) {
                        continue;
                    }

                    if (in_array(
                        strtolower($child->tagName),
                        [
                            'p',
                            'div',
                            'article',
                            'section',
                            'li',
                            'h1',
                            'h2',
                            'h3',
                            'h4',
                            'h5',
                            'h6',
                            'button',
                            'a',
                            'blockquote'
                        ],
                        true
                    )) {
                        $hasNestedBlock = true;
                        break;
                    }
                }

                if ($hasNestedBlock) {
                    return;
                }

                $text = trim(
                    preg_replace(
                        '/\s+/u',
                        ' ',
                        $element->textContent
                    )
                );

                if (
                    mb_strlen($text) < 3 ||
                    mb_strlen($text) > 1000
                ) {
                    return;
                }

                $blocks[] = [
                    'tag' => strtolower($element->tagName),
                    'text' => $text
                ];
            }
        );

        return $blocks;
    }

    private function removeUnwantedElements(Crawler $crawler): void
    {
        $crawler->filter(
            'script, style, noscript, svg, template, head'
        )->each(function (Crawler $node) {

            foreach ($node as $element) {

                if ($element->parentNode) {
                    $element->parentNode->removeChild($element);
                }
            }
        });
    }

    public function countWords(string $text): int
    {
        return str_word_count($text);
    }
    public function extractCss(string $html): array
    {
        $crawler = new Crawler($html);

        $css = [];

        // CSS incorporato nei tag <style>
        $crawler->filter('style')->each(
            function (Crawler $node) use (&$css) {
                $content = trim($node->text());

                if ($content !== '') {
                    $css[] = [
                        'source' => 'style_tag',
                        'content' => $content,
                    ];
                }
            }
        );

        // CSS inline negli attributi style
        $crawler->filter('[style]')->each(
            function (Crawler $node) use (&$css) {
                $element = $node->getNode(0);

                if (!$element instanceof \DOMElement) {
                    return;
                }

                $css[] = [
                    'source' => 'inline',
                    'tag' => strtolower($element->tagName),
                    'text' => trim($element->textContent),
                    'content' => $element->getAttribute('style'),
                ];
            }
        );

        return $css;
    }
}
