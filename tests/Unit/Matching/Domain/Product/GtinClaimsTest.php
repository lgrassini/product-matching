<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\TrustLevel;

final class GtinClaimsTest extends TestCase
{
    /**
     * The two EANs of a Buff neck warmer in store 28349. The inferred claim is made up.
     */
    public function testItKeepsOneClaimPerGtinTheMostTrustedOne(): void
    {
        $inferred = new GtinClaim(new Gtin('08428927369161'), TrustLevel::Inferred, 'EAN_DEDUCTED');
        $other = new GtinClaim(new Gtin('07613418016988'), TrustLevel::Explicit, 'EAN');
        $explicit = new GtinClaim(new Gtin('08428927369161'), TrustLevel::Explicit, 'EAN');

        $claims = new GtinClaims($inferred, $other, $explicit);

        self::assertSame([$explicit, $other], [...$claims]);
    }
}
