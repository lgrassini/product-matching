<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\InvalidCandidateLimit;

final class CandidateLimitTest extends TestCase
{
    #[DataProvider('belowOne')]
    public function testACandidateLimitBelowOneIsRejected(int $value): void
    {
        $this->expectException(InvalidCandidateLimit::class);

        new CandidateLimit($value);
    }

    /**
     * Made-up values: zero would find nothing, and a negative limit would drop products from the end.
     *
     * @return iterable<string, array{int}>
     */
    public static function belowOne(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }
}
