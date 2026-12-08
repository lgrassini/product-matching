<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\Candidate;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Candidate\SameBrandAndTitleTokensPass;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Infrastructure\Index\InMemoryProductIndex;
use ProductMatching\Tests\Builder\ProductBuilder;

final class SameBrandAndTitleTokensPassTest extends TestCase
{
    public function testItFindsTheSameBrandWithSharedTitleTokensRankedByHowManyAreShared(): void
    {
        // Real Buff titles from store 28349. The private title and The North Face product are made up.
        $private = ProductBuilder::aProduct()->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $dryFlx = ProductBuilder::aProduct()->withIdentity('28349', '100044')->withBrand('Buff')->withTitle('Buff - DryFlx R-Light Grey')->buildPublic();
        $polar = ProductBuilder::aProduct()->withIdentity('28349', '100072')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic();
        $otherBrand = ProductBuilder::aProduct()->withIdentity('28349', 'tnf-polar')->withBrand('The North Face')->withTitle('Polar Solid Black')->buildPublic();

        $index = new InMemoryProductIndex();
        $index->add($dryFlx);
        $index->add($polar);
        $index->add($otherBrand);

        // Polar shares "buff", "polar", "solid" and "black"; DryFlx shares only "buff".
        self::assertEquals([$polar, $dryFlx], self::publicProducts((new SameBrandAndTitleTokensPass($index, new CandidateLimit(10), new FrequentTokenCutoff(1000)))->candidatesFor($private, ['28349'])));
    }

    public function testATokenFoundInMoreProductsOfTheBrandThanTheCutoffIsSkipped(): void
    {
        // Real titles: the private Moab Speed 2 in store 77210, and Merrell products of store 28349. In the first 600 MB
        // of the public file, "moab" is in 495 of the 2,392 Merrell titles of that store. The cutoff of 3 is made up,
        // so that four products are enough to make "moab" frequent here.
        $private = ProductBuilder::aProduct()->withBrand('MERRELL')->withTitle('Chaussures de randonnée homme Moab Speed 2 Gtx gris')->buildPrivate();
        $moabSpeed2 = ProductBuilder::aProduct()->withIdentity('28349', '159222-10')->withBrand('Merrell')->withTitle('Merrell - MOAB Speed 2 Gore-Tex')->buildPublic();
        $index = new InMemoryProductIndex();
        $index->add($moabSpeed2);
        foreach (['165705-18', '165705-43', '165705-45'] as $code) {
            $index->add(ProductBuilder::aProduct()->withIdentity('28349', $code)->withBrand('Merrell')->withTitle('Merrell - MOAB 3 Gore-Tex')->buildPublic());
        }

        $pass = new SameBrandAndTitleTokensPass($index, new CandidateLimit(10), new FrequentTokenCutoff(3));

        // "moab", in four products, is skipped; the MOAB 3 shares nothing else, the MOAB Speed 2 still shares "speed" and "2".
        self::assertEquals([$moabSpeed2], self::publicProducts($pass->candidatesFor($private, ['28349'])));
    }

    public function testItsCandidatesNameThisPassAsTheirSource(): void
    {
        // Real Buff Polar title from store 28349. The private title is made up.
        $private = ProductBuilder::aProduct()->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $index = new InMemoryProductIndex();
        $index->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());

        $candidates = (new SameBrandAndTitleTokensPass($index, new CandidateLimit(10), new FrequentTokenCutoff(1000)))->candidatesFor($private, ['28349']);

        self::assertEquals(new CandidateSource('same brand and title tokens'), $candidates[0]->source);
    }

    public function testWhenEverySharedTokenIsFrequentTheRarestOneIsStillUsed(): void
    {
        // Real titles: the private women's MOAB 3 GTX in store 77210, and Merrell products of store 28349. With the
        // made-up cutoff of 2, both shared tokens are frequent: "moab" is in four products, "3" in three. Skipping both
        // would leave the product without candidates from this pass, so the rarer one, "3", is still used.
        $private = ProductBuilder::aProduct()->withBrand('MERRELL')->withTitle('Chaussures de randonnée femme MOAB 3 GTX beige')->buildPrivate();
        $index = new InMemoryProductIndex();
        $index->add(ProductBuilder::aProduct()->withIdentity('28349', '159222-10')->withBrand('Merrell')->withTitle('Merrell - MOAB Speed 2 Gore-Tex')->buildPublic());
        $moab3 = [];
        foreach (['165705-18', '165705-43', '165705-45'] as $code) {
            $moab3[] = $product = ProductBuilder::aProduct()->withIdentity('28349', $code)->withBrand('Merrell')->withTitle('Merrell - MOAB 3 Gore-Tex')->buildPublic();
            $index->add($product);
        }

        $pass = new SameBrandAndTitleTokensPass($index, new CandidateLimit(10), new FrequentTokenCutoff(2));

        self::assertEquals($moab3, self::publicProducts($pass->candidatesFor($private, ['28349'])));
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
