<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\InvalidSuggestionLimit;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;

final class SuggestionLimitTest extends TestCase
{
    #[DataProvider('belowOne')]
    public function testASuggestionLimitBelowOneIsRejectedWhenItIsCreated(int $value): void
    {
        $this->expectException(InvalidSuggestionLimit::class);

        new SuggestionLimit($value);
    }

    /**
     * Made-up values: zero would hide every suggestion, and a negative limit would cut from the end.
     *
     * @return iterable<string, array{int}>
     */
    public static function belowOne(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }
}
