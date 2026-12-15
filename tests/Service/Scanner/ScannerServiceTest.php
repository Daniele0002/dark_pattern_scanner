<?php

namespace App\Tests\Service\Scanner;

use App\Entity\DarkPattern;
use App\Entity\DetectionRule;
use App\Entity\Scan;
use App\Entity\ScanResult;
use App\Repository\DetectionRuleRepository;
use App\Service\Scanner\CssPatternDetector;
use App\Service\Scanner\DOMIndicatorDetector;
use App\Service\Scanner\HTMLAnalyzer;
use App\Service\Scanner\PageFetcher;
use App\Service\Scanner\ScannerService;
use App\Service\Scanner\SemanticPatternDetector;
use App\Service\Scanner\SitemapReader;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ScannerServiceTest extends TestCase
{
    public function testScanHtmlPersistsCountdownDomFinding(): void
    {
        $htmlAnalyzer = $this->createStub(HTMLAnalyzer::class);
        $htmlAnalyzer->method('extractText')->willReturn('');
        $htmlAnalyzer->method('extractTextBlocks')->willReturn([]);
        $htmlAnalyzer->method('extractCss')->willReturn([]);
        $htmlAnalyzer->method('countWords')->willReturn(0);

        $semanticDetector = $this->createStub(SemanticPatternDetector::class);
        $semanticDetector->method('detect')->willReturn([]);

        $domDetector = $this->createStub(DOMIndicatorDetector::class);
        $domDetector->method('detect')->willReturn([[
            'pattern' => 'Urgency',
            'score' => 0.85,
            'text' => 'L\'offerta scade tra 10:00',
            'signals' => [[
                'keyword' => 'countdown-time',
            ]],
        ]]);

        $cssDetector = $this->createStub(CssPatternDetector::class);
        $cssDetector->method('detect')->willReturn([]);

        $rule = new DetectionRule();
        $darkPattern = new DarkPattern();
        $rule->setDarkPattern($darkPattern);

        $ruleRepository = $this->createMock(DetectionRuleRepository::class);
        $ruleRepository->expects(self::once())
            ->method('findOneByDarkPatternName')
            ->with('Countdown Timer')
            ->willReturn($rule);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('persist')
            ->with(self::callback(static fn (object $result): bool =>
                $result instanceof ScanResult
                && $result->getEvidence() === 'L\'offerta scade tra 10:00'
                && $result->getDetectionRule() === $rule
                && $result->getDarkPattern() === $darkPattern
            ));

        $service = new ScannerService(
            $this->createStub(SitemapReader::class),
            $this->createStub(PageFetcher::class),
            $htmlAnalyzer,
            $semanticDetector,
            $domDetector,
            $cssDetector,
            $entityManager,
            $ruleRepository,
        );

        $result = $service->scanHtml(new Scan(), '<html></html>', 'shop-urgenza.html');

        self::assertSame('success', $result[0]['status']);
        self::assertCount(1, $result[0]['domMatches']);
    }
}
