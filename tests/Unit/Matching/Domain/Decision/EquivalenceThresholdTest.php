<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\InvalidEquivalenceThreshold;

final class EquivalenceThresholdTest extends TestCase
{
    #[DataProvider('outsideZeroToOne')]
    public function testAnEquivalenceThresholdOutsideZeroToOneIsRejected(float $value): void
    {
        $this->expectException(InvalidEquivalenceThreshold::class);

        new EquivalenceThreshold($value);
    }

    /**
     * Made-up values: title similarity runs from 0 to 1, so a threshold outside it would make every pair, or no pair,
     * equivalent offers.
     *
     * @return iterable<string, array{float}>
     */
    public static function outsideZeroToOne(): iterable
    {
        yield 'below zero' => [-0.1];
        yield 'above one' => [1.1];
    }
}
