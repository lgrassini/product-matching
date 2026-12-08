<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\Candidate;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Candidate\SameGtinPass;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Infrastructure\Index\InMemoryProductIndex;
use ProductMatching\Tests\Builder\ProductBuilder;

final class SameGtinPassTest extends TestCase
{
    public function testItFindsThePublicProductsWithTheSameGtinInTheRivalStoresOnly(): void
    {
        // Buff DryFlx's EAN in store 28349. Store 28843 sells it too but is not a rival store here (made up).
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->buildPrivate();
        $inRivalStore = ProductBuilder::aProduct()->withIdentity('28349', '100044')->withGtin('08428927369161')->buildPublic();
        $inOtherStore = ProductBuilder::aProduct()->withIdentity('28843', 'buff-dryflx')->withGtin('08428927369161')->buildPublic();
        $otherGtin = ProductBuilder::aProduct()->withIdentity('28349', '100100')->withGtin('07613418016988')->buildPublic();

        $index = new InMemoryProductIndex();
        $index->add($inRivalStore);
        $index->add($inOtherStore);
        $index->add($otherGtin);

        self::assertEquals([$inRivalStore], self::publicProducts((new SameGtinPass($index, new CandidateLimit(10)))->candidatesFor($private, ['28349'])));
    }

    public function testItsCandidatesNameThisPassAsTheirSource(): void
    {
        // Buff DryFlx's EAN in store 28349.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->buildPrivate();
        $index = new InMemoryProductIndex();
        $index->add(ProductBuilder::aProduct()->withIdentity('28349', '100044')->withGtin('08428927369161')->buildPublic());

        $candidates = (new SameGtinPass($index, new CandidateLimit(10)))->candidatesFor($private, ['28349']);

        self::assertEquals(new CandidateSource('same GTIN'), $candidates[0]->source);
    }

    public function testAProductSharingTwoGtinsTakesOneSlotOfTheLimit(): void
    {
        // Buff DryFlx's real EANs in store 28349: it shares two with the private product, Polar shares one. K = 2 is made up.
        $private = ProductBuilder::aProduct()->withGtin('07613418016988')->withGtin('08428927369161')->buildPrivate();
        $dryFlx = ProductBuilder::aProduct()->withIdentity('28349', '100044')->withGtin('08428927369161')->withGtin('07613418016988')->buildPublic();
        $polar = ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->buildPublic();

        $index = new InMemoryProductIndex();
        $index->add($dryFlx);
        $index->add($polar);

        self::assertEquals([$dryFlx, $polar], self::publicProducts((new SameGtinPass($index, new CandidateLimit(2)))->candidatesFor($private, ['28349'])));
    }

    public function testARestrictedCirculationNumberFindsNoCandidates(): void
    {
        // A real in-store number (EAN-13 starting with 2) from the private sample. The public product and K = 10 are made up.
        $private = ProductBuilder::aProduct()->withGtin('02050002999176')->buildPrivate();
        $index = new InMemoryProductIndex();
        $index->add(ProductBuilder::aProduct()->withIdentity('28349', 'in-store-code')->withGtin('02050002999176')->buildPublic());

        self::assertSame([], (new SameGtinPass($index, new CandidateLimit(10)))->candidatesFor($private, ['28349']));
    }

    /**
     * @param list<Candidate> $candidates
     *
     * @return list<PublicProduct>
     */
    private static function publicProducts(array $candidates): array
    {
        return array_map(static fn (Candidate $candidate): PublicProduct => $candidate->publicProduct, $candidates);
    }
}
