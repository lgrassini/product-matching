<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\GtinComparator;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TrustLevel;

final class GtinComparatorTest extends TestCase
{
    /**
     * Merrell MOAB 3 GTX, size 47: explicit EAN in the private catalogue, inferred EAN in store 28349.
     */
    public function testASharedGtinAgreesWithTheWeakerTrustLevelOfTheTwoClaims(): void
    {
        $gtin = new Gtin('00195021856962');
        $private = new PrivateProduct(
            new ProductIdentity('77210', '5527b8b0', ''),
            new GtinClaims(new GtinClaim($gtin, TrustLevel::Explicit, 'EAN')),
        );
        $public = new PublicProduct(
            new ProductIdentity('28349', '165705', '165705-45'),
            new GtinClaims(new GtinClaim($gtin, TrustLevel::Inferred, 'EAN_DEDUCTED')),
        );

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Agree, $evidence->agreement);
        self::assertSame(TrustLevel::Inferred, $evidence->trustLevel);
    }
}
