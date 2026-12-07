<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\TrustLevel;

final class TrustLevelTest extends TestCase
{
    #[DataProvider('levels')]
    public function testALevelIsAtLeastTheSameOrALowerLevel(TrustLevel $level, TrustLevel $minimum, bool $expected): void
    {
        self::assertSame($expected, $level->isAtLeast($minimum));
    }

    /**
     * @return iterable<string, array{TrustLevel, TrustLevel, bool}>
     */
    public static function levels(): iterable
    {
        yield 'explicit, minimum source-derived' => [TrustLevel::Explicit, TrustLevel::SourceDerived, true];
        yield 'source-derived, minimum source-derived' => [TrustLevel::SourceDerived, TrustLevel::SourceDerived, true];
        yield 'inferred, minimum source-derived' => [TrustLevel::Inferred, TrustLevel::SourceDerived, false];
        yield 'derived from REF, minimum inferred' => [TrustLevel::DerivedFromRef, TrustLevel::Inferred, false];
        yield 'inferred, minimum derived from REF' => [TrustLevel::Inferred, TrustLevel::DerivedFromRef, true];
    }
}
