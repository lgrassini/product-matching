<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\InvalidGtinClaim;
use ProductMatching\Matching\Domain\Product\TrustLevel;

final class GtinClaimTest extends TestCase
{
    #[DataProvider('blankProvenances')]
    public function testAClaimWithoutProvenanceIsRejected(string $provenance): void
    {
        $this->expectException(InvalidGtinClaim::class);

        new GtinClaim(new Gtin('03760267401916'), TrustLevel::Explicit, $provenance);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blankProvenances(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces only' => ['  '];
    }
}
