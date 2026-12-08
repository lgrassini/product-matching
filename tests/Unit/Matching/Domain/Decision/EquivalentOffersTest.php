<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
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
}
