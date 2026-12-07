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

    /**
     * Harbinger gloves: size XL in the private catalogue, size XS in store 28843, each with its own explicit EAN.
     */
    public function testGtinsWithNothingInCommonConflict(): void
    {
        $private = new PrivateProduct(
            new ProductIdentity('77210', '8649060b', ''),
            new GtinClaims(new GtinClaim(new Gtin('03700006222525'), TrustLevel::Explicit, 'EAN')),
        );
        $public = new PublicProduct(
            new ProductIdentity('28843', '2806533', '2806538.0'),
            new GtinClaims(new GtinClaim(new Gtin('03700006222358'), TrustLevel::Explicit, 'EAN')),
        );

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Conflict, $evidence->agreement);
    }

    /**
     * Merrell All Out Crush 2 in store 28349 has only an EAN_INVALID value, which is never used, so it has no GTIN claim.
     */
    public function testAProductWithoutAGtinIsUnknownNotAConflict(): void
    {
        $private = new PrivateProduct(
            new ProductIdentity('77210', '5527b8b0', ''),
            new GtinClaims(new GtinClaim(new Gtin('00195021856962'), TrustLevel::Explicit, 'EAN')),
        );
        $public = new PublicProduct(
            new ProductIdentity('28349', '78931', '78931-10'),
            new GtinClaims(),
        );

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Unknown, $evidence->agreement);
    }

    /**
     * A private short carries the in-store number 00000020036232 (an EAN-8 starting with 2).
     * The public product with the same number is made up: no such number appears on both sides of the sample.
     */
    public function testASharedRestrictedCirculationNumberIsNotAnAgreement(): void
    {
        $inStoreNumber = new Gtin('00000020036232');
        $private = new PrivateProduct(
            new ProductIdentity('77210', '19819b99', ''),
            new GtinClaims(new GtinClaim($inStoreNumber, TrustLevel::Explicit, 'EAN')),
        );
        $public = new PublicProduct(
            new ProductIdentity('28843', 'made-up', ''),
            new GtinClaims(new GtinClaim($inStoreNumber, TrustLevel::Explicit, 'EAN')),
        );

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Unknown, $evidence->agreement);
    }
}
