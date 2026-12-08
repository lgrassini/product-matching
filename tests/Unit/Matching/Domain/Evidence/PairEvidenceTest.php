<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\BrandComparator;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinComparator;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\InvalidPairEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Evidence\VariantComparator;
use ProductMatching\Matching\Domain\Evidence\VariantEvidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Tests\Builder\GtinAgreement;
use ProductMatching\Tests\Builder\ProductBuilder;

final class PairEvidenceTest extends TestCase
{
    public function testEachPieceOfEvidenceIsFoundByItsKind(): void
    {
        $gtin = GtinAgreement::at(TrustLevel::Inferred);
        $brand = BrandEvidence::conflict();
        $title = new TitleEvidence(0.625);

        $pairEvidence = new PairEvidence($gtin, $brand, $title);

        self::assertSame($gtin, $pairEvidence->get(GtinEvidence::class));
        self::assertSame($brand, $pairEvidence->get(BrandEvidence::class));
        self::assertSame($title, $pairEvidence->get(TitleEvidence::class));
    }

    public function testEachComparatorGivenAddsItsEvidence(): void
    {
        // Harbinger gloves from the fixture: the same explicit EAN and brand on both sides, different sizes.
        $private = ProductBuilder::aProduct()->withGtin('03700006222525')->withBrand('HARBINGER')->withVariant('XL')->buildPrivate();
        $public = ProductBuilder::aProduct()->withGtin('03700006222525')->withBrand('Harbinger')->withVariant('XS')->buildPublic();

        $pairEvidence = PairEvidence::collect($private, $public, new GtinComparator(), new BrandComparator(), new VariantComparator());

        self::assertSame(Agreement::Agree, $pairEvidence->get(GtinEvidence::class)->agreement);
        self::assertSame(Agreement::Agree, $pairEvidence->get(BrandEvidence::class)->agreement);
        self::assertSame(Agreement::Conflict, $pairEvidence->get(VariantEvidence::class)->agreement);
    }

    public function testAskingForAKindThePairHasNotCollectedIsRejected(): void
    {
        $pairEvidence = new PairEvidence(GtinEvidence::unknown(), BrandEvidence::agree());

        $this->expectException(InvalidPairEvidence::class);

        $pairEvidence->get(TitleEvidence::class);
    }

    public function testTwoPiecesOfEvidenceOfTheSameKindAreRejected(): void
    {
        $this->expectException(InvalidPairEvidence::class);

        new PairEvidence(GtinAgreement::at(TrustLevel::Explicit), GtinEvidence::conflict());
    }
}
