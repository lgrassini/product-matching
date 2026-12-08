<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Candidate\InvalidFrequentTokenCutoff;

final class FrequentTokenCutoffTest extends TestCase
{
    #[DataProvider('belowOne')]
    public function testAFrequentTokenCutoffBelowOneIsRejected(int $value): void
    {
        $this->expectException(InvalidFrequentTokenCutoff::class);

        new FrequentTokenCutoff($value);
    }

    /**
     * Made-up values: below 1, every token would be skipped and pass B would find nothing.
     *
     * @return iterable<string, array{int}>
     */
    public static function belowOne(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }
}
