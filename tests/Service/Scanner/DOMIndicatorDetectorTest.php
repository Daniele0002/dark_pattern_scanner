<?php

namespace App\Tests\Service\Scanner;

use App\Service\Scanner\DOMIndicatorDetector;
use PHPUnit\Framework\TestCase;

final class DOMIndicatorDetectorTest extends TestCase
{
    private DOMIndicatorDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new DOMIndicatorDetector();
    }

    public function testDetectsTimeWithExpiryContext(): void
    {
        $results = $this->detector->detect(
            '<html><body><div class="banner">L\'offerta scade tra <span>10:00</span></div></body></html>'
        );

        self::assertNotEmpty($this->urgencyResults($results));
    }

    public function testDoesNotTreatBareTimeAsCountdown(): void
    {
        $results = $this->detector->detect('<html><body><span>10:00</span></body></html>');

        self::assertSame([], $this->urgencyResults($results));
    }

    public function testDetectsExplicitCountdownAttributes(): void
    {
        foreach (
            [
                '<html><body><div data-countdown></div></body></html>',
                '<html><body><span id="timer"></span></body></html>',
                '<html><body><div data-timer=""></div></body></html>',
            ] as $html
        ) {
            self::assertNotEmpty($this->urgencyResults($this->detector->detect($html)), $html);
        }
    }

    private function urgencyResults(array $results): array
    {
        return array_values(array_filter(
            $results,
            static fn(array $result): bool => $result['pattern'] === 'Urgency'
        ));
    }
}
