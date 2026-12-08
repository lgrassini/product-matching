<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\Candidate;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Candidate\Candidates;
use ProductMatching\Matching\Domain\Candidate\SameBrandAndTitleTokensPass;
use ProductMatching\Matching\Domain\Candidate\SameGtinPass;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Infrastructure\Index\InMemoryProductIndex;
use ProductMatching\Tests\Builder\ProductBuilder;

final class CandidatesTest extends TestCase
{
    public function testAPublicProductFoundByBothPassesIsOneCandidate(): void
    {
        // Real Buff titles and EAN from store 28349. The private title and K = 10 are made up.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $polar = ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic();
        $dryFlx = ProductBuilder::aProduct()->withIdentity('28349', '100044')->withBrand('Buff')->withTitle('Buff - DryFlx R-Light Grey')->buildPublic();

        $index = new InMemoryProductIndex();
        $index->add($polar);
        $index->add($dryFlx);

        // Pass A finds Polar; pass B finds Polar, then DryFlx.
        $candidates = new Candidates(
            ...(new SameGtinPass($index, new CandidateLimit(10)))->candidatesFor($private, ['28349']),
            ...(new SameBrandAndTitleTokensPass($index, new CandidateLimit(10), new FrequentTokenCutoff(1000)))->candidatesFor($private, ['28349']),
        );

        self::assertEquals([$polar, $dryFlx], self::publicProducts($candidates->toList()));
    }

    public function testACandidateFoundByBothPassesNamesBothAsItsSource(): void
    {
        // Real Buff Polar title and EAN from store 28349. The private title is made up.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $index = new InMemoryProductIndex();
        $index->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());

        $candidates = new Candidates(
            ...(new SameGtinPass($index, new CandidateLimit(10)))->candidatesFor($private, ['28349']),
            ...(new SameBrandAndTitleTokensPass($index, new CandidateLimit(10), new FrequentTokenCutoff(1000)))->candidatesFor($private, ['28349']),
        );

        self::assertEquals(new CandidateSource('same GTIN', 'same brand and title tokens'), $candidates->toList()[0]->source);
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
