<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Tests\Builder\ProductBuilder;

final class EquivalentOffersTest extends TestCase
{
    public function testTwoOffersWithASharedGtinTheSameBrandNoVariantConflictAndNearIdenticalTitlesAreEquivalent(): void
    {
        // Two real listings of one TYR latex swim cap in store 28843: the same EAN and brand, no size, and titles that
        // share 6 of their 7 distinct words (0.86). The threshold of 0.8 is the one proposed for configuration.
        $cap = ProductBuilder::aProduct()->withIdentity('28843', '2895345')->withGtin('00036702211000')->withBrand('Tyr')->withTitle('Bonnet de bain latex Tyr Blanc Tyr')->buildPublic();
        $solidCap = ProductBuilder::aProduct()->withIdentity('28843', '2287988')->withGtin('00036702211000')->withBrand('Tyr')->withTitle('Bonnet de Bain Tyr Solid Latex Blanc Tyr')->buildPublic();

        self::assertTrue(new EquivalentOffers(new EquivalenceThreshold(0.8))->areEquivalent($cap, $solidCap));
    }

    #[DataProvider('offersThatDifferOnOnePoint')]
    public function testOffersThatDifferOnOnePointAreNotEquivalent(PublicProduct $one, PublicProduct $other): void
    {
        self::assertFalse(new EquivalentOffers(new EquivalenceThreshold(0.8))->areEquivalent($one, $other));
    }

    /**
     * Real pairs that share an EAN in one store but are different products, then the TYR cap against itself changed
     * on one point (made up).
     *
     * @return iterable<string, array{PublicProduct, PublicProduct}>
     */
    public static function offersThatDifferOnOnePoint(): iterable
    {
        $julbo = ProductBuilder::aProduct()->withGtin('03660576188396')->withBrand('Julbo');
        yield 'titles too different: two Julbo glasses, 4 of 7 words (0.57)' => [
            $julbo->withIdentity('28349', '100813')->withTitle('Julbo - Fury Spectron 3 CF')->buildPublic(),
            $julbo->withIdentity('28349', '100841')->withTitle('Julbo - Shield Spectron 3 CF M')->buildPublic(),
        ];

        $buff = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('Buff');
        yield 'titles too different: two Buff neck warmers' => [
            $buff->withIdentity('28349', '100044')->withTitle('Buff - DryFlx R-Light Grey')->buildPublic(),
            $buff->withIdentity('28349', '100072')->withTitle('Buff - Polar Solid Black')->buildPublic(),
        ];

        $moab3 = ProductBuilder::aProduct()->withGtin('00195021856962', TrustLevel::Inferred, 'EAN_DEDUCTED')->withBrand('Merrell')->withTitle('Merrell - MOAB 3 Gore-Tex');
        yield 'variant conflict: two sizes of the Merrell MOAB 3' => [
            $moab3->withIdentity('28349', '165705-18')->withVariant('41.5')->buildPublic(),
            $moab3->withIdentity('28349', '165705-45')->withVariant('47')->buildPublic(),
        ];

        $cap = self::tyrCap();
        yield 'another brand' => [$cap->buildPublic(), $cap->withIdentity('28843', 'cap')->withBrand('Speedo')->buildPublic()];
        yield 'no brand on one side' => [$cap->buildPublic(), $cap->withIdentity('28843', 'cap')->withoutBrand()->buildPublic()];
        yield 'another GTIN' => [$cap->buildPublic(), self::tyrCap('03660576188396')->withIdentity('28843', 'cap')->buildPublic()];
        yield 'no GTIN on one side' => [$cap->buildPublic(), self::tyrCap(null)->withIdentity('28843', 'cap')->buildPublic()];
        yield 'only a restricted circulation number shared' => [
            self::tyrCap('00000025061000')->buildPublic(),
            self::tyrCap('00000025061000')->withIdentity('28843', 'cap')->buildPublic(),
        ];
    }

    private static function tyrCap(?string $gtin = '00036702211000'): ProductBuilder
    {
        $cap = ProductBuilder::aProduct()->withIdentity('28843', '2895345')->withBrand('Tyr')->withTitle('Bonnet de bain latex Tyr Blanc Tyr');

        return $gtin === null ? $cap : $cap->withGtin($gtin);
    }
}
