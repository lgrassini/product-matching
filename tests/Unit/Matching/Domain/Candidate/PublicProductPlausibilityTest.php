<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\PublicProductPlausibility;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Tests\Builder\ProductBuilder;

final class PublicProductPlausibilityTest extends TestCase
{
    #[DataProvider('publicProducts')]
    public function testAPublicProductIsPlausibleOnlyIfItSharesAGtinOrABrandWithThePrivateCatalogue(PublicProduct $public, bool $plausible): void
    {
        // Two real private products of the fixture: Merrell MOAB 3 GTX size 47 and Harbinger gloves size XL.
        $plausibility = PublicProductPlausibility::of([
            ProductBuilder::aProduct()->withGtin('00195021856962')->withBrand('MERRELL')->buildPrivate(),
            ProductBuilder::aProduct()->withGtin('03700006222525')->withBrand('HARBINGER')->buildPrivate(),
        ]);

        self::assertSame($plausible, $plausibility->isSatisfiedBy($public));
    }

    /**
     * @return iterable<string, array{PublicProduct, bool}>
     */
    public static function publicProducts(): iterable
    {
        // Merrell size 47 in store 28349, its inferred EAN taken without a brand (made up): pass A can find it.
        yield 'shared GTIN' => [ProductBuilder::aProduct()->withGtin('00195021856962', TrustLevel::Inferred, 'EAN_DEDUCTED')->withoutBrand()->buildPublic(), true];
        // Harbinger gloves size XS in store 28843: another EAN, the same brand. Pass B can find it.
        yield 'shared brand' => [ProductBuilder::aProduct()->withGtin('03700006222358')->withBrand('Harbinger')->buildPublic(), true];
        // The Patagonia sweatshirt of store 28349: no pass could ever find it for this catalogue.
        yield 'neither' => [ProductBuilder::aProduct()->withBrand('Patagonia')->buildPublic(), false];
    }
}
