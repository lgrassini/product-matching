<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\InvalidGtinAgreement;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\TrustLevel;

final class GtinEvidenceTest extends TestCase
{
    public function testAnAgreementBetweenClaimsOfDifferentGtinsIsRejected(): void
    {
        // Real EANs: Merrell MOAB 3 GTX size 47, and Harbinger gloves size XL. They do not agree.
        $this->expectException(InvalidGtinAgreement::class);
        $this->expectExceptionMessage('A GTIN agreement needs one GTIN on both sides, not 00195021856962 and 03700006222525.');

        GtinEvidence::agree(
            new GtinClaim(new Gtin('00195021856962'), TrustLevel::Explicit, 'EAN'),
            new GtinClaim(new Gtin('03700006222525'), TrustLevel::Explicit, 'EAN'),
        );
    }
}
