<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\InvalidMinimumTitleSimilarity;
use ProductMatching\Matching\Domain\Decision\MinimumTitleSimilarity;

final class MinimumTitleSimilarityTest extends TestCase
{
    #[DataProvider('outsideZeroToOne')]
    public function testAMinimumTitleSimilarityOutsideZeroToOneIsRejected(float $value): void
    {
        $this->expectException(InvalidMinimumTitleSimilarity::class);

        new MinimumTitleSimilarity($value);
    }

    /**
     * Made-up values: title similarity runs from 0 to 1, so a minimum outside it would let every inferred GTIN
     * become a connection, or none.
     *
     * @return iterable<string, array{float}>
     */
    public static function outsideZeroToOne(): iterable
    {
        yield 'below zero' => [-0.1];
        yield 'above one' => [1.1];
    }
}
