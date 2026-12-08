<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\InvalidScore;
use ProductMatching\Matching\Domain\Decision\Score;

final class ScoreTest extends TestCase
{
    #[DataProvider('outOfRange')]
    public function testAScoreOutsideZeroToOneIsRejected(float $value): void
    {
        $this->expectException(InvalidScore::class);

        new Score($value);
    }

    /**
     * Made-up values just outside the range.
     *
     * @return iterable<string, array{float}>
     */
    public static function outOfRange(): iterable
    {
        yield 'below 0' => [-0.01];
        yield 'above 1' => [1.01];
    }
}
