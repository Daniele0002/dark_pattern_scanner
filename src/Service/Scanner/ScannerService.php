<?php

namespace App\Service\Scanner;

use App\Entity\Scan;
use App\Entity\ScanResult;
use App\Repository\DetectionRuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class ScannerService
{
    public function __construct(
        private SitemapReader $sitemapReader,
        private PageFetcher $pageFetcher,
        private HTMLAnalyzer $htmlAnalyzer,
        private SemanticPatternDetector $semanticPatternDetector,
        private DOMIndicatorDetector $domIndicatorDetector,
        private CssPatternDetector $cssPatternDetector,
        private EntityManagerInterface $entityManager,
        private DetectionRuleRepository $detectionRuleRepository,

    ) {}
    private LoggerInterface $logger;



    public function scan(Scan $scan): array
    {
        $scan->setStatus('running');
        $scan->setStartedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        try {
            $pages = $this->sitemapReader->read($scan->getUrl());

            if (empty($pages)) {
                $pages = [$scan->getUrl()];
            }
            $results = [];

            foreach ($pages as $pageUrl) {
                try {
                    // 1. Recuperiamo il codice HTML
                    $html = $this->pageFetcher->fetch($pageUrl);

                    // 2. Estraiamo il testo completo
                    $text = $this->htmlAnalyzer->extractText($html);

                    // 3. Estraiamo i singoli blocchi HTML
                    $blocks = $this->htmlAnalyzer->extractTextBlocks($html);


                    // Rilevamento semantico: unico motore testuale attivo.
                    $semanticMatches =
                        $this->semanticPatternDetector->detect($blocks);

                    // 6. Rilevamento degli indicatori DOM
                    $domMatches = $this->domIndicatorDetector->detect($html);
                    $this->persistCountdownDomMatches($scan, $domMatches);
                    // 7. Analisi degli indicatori CSS
                    $cssBlocks = $this->htmlAnalyzer->extractCss($html);

                    $cssMatches = $this->cssPatternDetector->detect($cssBlocks);

                    // Salviamo i rilevamenti semantici
                    foreach ($semanticMatches as $match) {

                        $scanResult = new ScanResult();

                        $scanResult->setScan($scan);
                        $scanResult->setDetectionRule($match['ruleEntity']);
                        $scanResult->setDarkPattern(
                            $match['ruleEntity']->getDarkPattern()
                        );

                        // La frase individuata sul sito è l'evidenza
                        $scanResult->setEvidence($match['sentence']);

                        // Salviamo il punteggio di similarità
                        $scanResult->setConfidence($match['similarity']);

                        $scanResult->setCreatedAt(
                            new \DateTimeImmutable()
                        );

                        $this->entityManager->persist($scanResult);
                    }

                    // 8. Restituiamo tutti i risultati
                    $results[] = [
                        'url' => $pageUrl,
                        'wordCount' => $this->htmlAnalyzer->countWords($text),
                        'semanticMatches' => $semanticMatches,
                        'domMatches' => $domMatches,
                        'cssMatches' => $cssMatches,
                        'status' => 'success'



                    ];
                } catch (\RuntimeException $e) {
                    $results[] = [
                        'url' => $pageUrl,
                        'wordCount' => 0,
                        'matches' => [],
                        'semanticMatches' => [],
                        'domMatches' => [],
                        'status' => 'inaccessible',
                        'message' => $e->getMessage()
                    ];

                    continue;
                }
            }

            $scan->setStatus('completed');
            $scan->setCompletedAt(new \DateTimeImmutable());

            $this->entityManager->flush();

            return $results;
        } catch (\Throwable $e) {
            $scan->setStatus('failed');
            $scan->setCompletedAt(new \DateTimeImmutable());

            $this->entityManager->flush();

            throw $e;
        }
    }
    /** Analizza contenuto HTML locale con il motore semantico e gli indicatori strutturali. */
    public function scanHtml(Scan $scan, string $html, string $sourceName = 'progetto caricato'): array
    {
        $scan->setStatus('running');
        $scan->setStartedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        try {
            $text = $this->htmlAnalyzer->extractText($html);
            $blocks = $this->htmlAnalyzer->extractTextBlocks($html);
            $semanticMatches = $this->semanticPatternDetector->detect($blocks);
            $domMatches = $this->domIndicatorDetector->detect($html);
            $this->persistCountdownDomMatches($scan, $domMatches);
            $cssBlocks = $this->htmlAnalyzer->extractCss($html);

            $cssMatches = $this->cssPatternDetector->detect($cssBlocks);

            foreach ($semanticMatches as $match) {
                $result = new ScanResult();
                $result->setScan($scan);
                $result->setDetectionRule($match['ruleEntity']);
                $result->setDarkPattern($match['ruleEntity']->getDarkPattern());
                $result->setEvidence($match['sentence']);
                $result->setConfidence($match['similarity']);
                $result->setCreatedAt(new \DateTimeImmutable());
                $this->entityManager->persist($result);
            }

            $scan->setStatus('completed');
            $scan->setCompletedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            return [[
                'url' => 'file://' . basename($sourceName),
                'wordCount' => $this->htmlAnalyzer->countWords($text),
                'semanticMatches' => $semanticMatches,
                'domMatches' => $domMatches,
                'cssMatches' => $cssMatches,
                'status' => 'success',
            ]];
        } catch (\Throwable $e) {
            $scan->setStatus('failed');
            $scan->setCompletedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
            throw $e;
        }
    }

    /** Persist only explicit countdown findings using their existing theory rule. */
    private function persistCountdownDomMatches(Scan $scan, array $domMatches): void
    {
        $countdownMatches = array_values(array_filter(
            $domMatches,
            static function (array $match): bool {
                if (($match['pattern'] ?? null) !== 'Urgency') {
                    return false;
                }

                foreach ($match['signals'] ?? [] as $signal) {
                    if (in_array($signal['keyword'] ?? null, [
                        'countdown-time',
                        'countdown',
                        'timer',
                        'data-countdown',
                        'data-timer',
                    ], true)) {
                        return true;
                    }
                }

                return false;
            }
        ));

        if ($countdownMatches === []) {
            return;
        }

        $rule = $this->detectionRuleRepository->findOneByDarkPatternName('Countdown Timer');
        if ($rule === null) {
            return;
        }

        foreach ($countdownMatches as $match) {
            $result = new ScanResult();
            $result->setScan($scan);
            $result->setDetectionRule($rule);
            $result->setDarkPattern($rule->getDarkPattern());
            $result->setEvidence((string) ($match['text'] ?? 'Countdown rilevato nel markup HTML.'));
            $result->setConfidence((float) ($match['score'] ?? 0.0));
            $result->setCreatedAt(new \DateTimeImmutable());
            $this->entityManager->persist($result);
        }
    }
}
