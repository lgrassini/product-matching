<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Candidate\SameBrandAndTitleTokensPass;
use ProductMatching\Matching\Domain\Candidate\SameGtinPass;
use ProductMatching\Matching\Infrastructure\Index\InMemoryProductIndex;
use ProductMatching\Tests\Builder\ProductBuilder;

final class BoundedCandidatesTest extends TestCase
{
    public function testEachPassReturnsAtMostKCandidatesEvenWhenAWholeStoreQualifies(): void
    {
        // Made up: a whole rival store of 1,000 products sharing Buff DryFlx's EAN, brand and title words, and K = 5.
        // The frequent-token cutoff of 1,000 keeps every token, so only K bounds pass B here.
        $index = new InMemoryProductIndex();
        for ($code = 1; $code <= 1000; ++$code) {
            $index->add(ProductBuilder::aProduct()
                ->withIdentity('28349', (string) $code)
                ->withGtin('08428927369161')
                ->withBrand('Buff')
                ->withTitle('Buff DryFlx R-Light Grey')
                ->buildPublic());
        }
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff DryFlx Grey')->buildPrivate();

        self::assertCount(5, (new SameGtinPass($index, new CandidateLimit(5)))->candidatesFor($private, ['28349']));
        self::assertCount(5, (new SameBrandAndTitleTokensPass($index, new CandidateLimit(5), new FrequentTokenCutoff(1000)))->candidatesFor($private, ['28349']));
    }
}
