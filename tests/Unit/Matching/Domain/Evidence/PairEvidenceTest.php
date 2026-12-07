<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\InvalidPairEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;

final class PairEvidenceTest extends TestCase
{
    public function testEachPieceOfEvidenceIsFoundByItsKind(): void
    {
        $gtin = GtinEvidence::agree(TrustLevel::Inferred);
        $brand = BrandEvidence::conflict();
        $title = new TitleEvidence(0.625);

        $pairEvidence = new PairEvidence($gtin, $brand, $title);

        self::assertSame($gtin, $pairEvidence->get(GtinEvidence::class));
        self::assertSame($brand, $pairEvidence->get(BrandEvidence::class));
        self::assertSame($title, $pairEvidence->get(TitleEvidence::class));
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

        new PairEvidence(GtinEvidence::agree(TrustLevel::Explicit), GtinEvidence::conflict());
    }
}
