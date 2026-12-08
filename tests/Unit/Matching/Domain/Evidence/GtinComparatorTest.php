<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\GtinComparator;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Tests\Builder\ProductBuilder;

final class GtinComparatorTest extends TestCase
{
    /**
     * Merrell MOAB 3 GTX, size 47: explicit EAN in the private catalogue, inferred EAN in store 28349.
     */
    public function testASharedGtinAgreesWithTheWeakerTrustLevelOfTheTwoClaims(): void
    {
        $private = ProductBuilder::aProduct()->withGtin('00195021856962')->buildPrivate();
        $public = ProductBuilder::aProduct()->withGtin('00195021856962', TrustLevel::Inferred, 'EAN_DEDUCTED')->buildPublic();

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Agree, $evidence->agreement);
        self::assertSame(TrustLevel::Inferred, $evidence->trustLevel);
    }

    /**
     * Merrell MOAB 3 GTX, size 47: the agreement keeps the keys that stated the shared GTIN on each side, for the reviewer.
     */
    public function testASharedGtinKeepsTheClaimsThatStatedItOnEachSide(): void
    {
        $private = ProductBuilder::aProduct()->withGtin('00195021856962')->buildPrivate();
        $public = ProductBuilder::aProduct()->withGtin('00195021856962', TrustLevel::Inferred, 'EAN_DEDUCTED')->buildPublic();

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame('EAN', $evidence->privateClaim?->provenance);
        self::assertSame('EAN_DEDUCTED', $evidence->publicClaim?->provenance);
    }

    /**
     * Harbinger gloves: size XL in the private catalogue, size XS in store 28843, each with its own explicit EAN.
     */
    public function testGtinsWithNothingInCommonConflict(): void
    {
        $private = ProductBuilder::aProduct()->withGtin('03700006222525')->buildPrivate();
        $public = ProductBuilder::aProduct()->withGtin('03700006222358')->buildPublic();

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Conflict, $evidence->agreement);
    }

    /**
     * Merrell All Out Crush 2 in store 28349 has only an EAN_INVALID value, which is never used, so it has no GTIN claim.
     */
    public function testAProductWithoutAGtinIsUnknownNotAConflict(): void
    {
        $private = ProductBuilder::aProduct()->withGtin('00195021856962')->buildPrivate();
        $public = ProductBuilder::aProduct()->buildPublic();

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Unknown, $evidence->agreement);
    }

    /**
     * A private short carries the in-store number 00000020036232 (an EAN-8 starting with 2).
     * The public product with the same number is made up: no such number appears on both sides of the sample.
     */
    public function testASharedRestrictedCirculationNumberIsNotAnAgreement(): void
    {
        $private = ProductBuilder::aProduct()->withGtin('00000020036232')->buildPrivate();
        $public = ProductBuilder::aProduct()->withGtin('00000020036232')->buildPublic();

        $evidence = (new GtinComparator())->compare($private, $public);

        self::assertSame(Agreement::Unknown, $evidence->agreement);
    }
}
