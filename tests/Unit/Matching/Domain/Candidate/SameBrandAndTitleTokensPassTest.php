<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\SameBrandAndTitleTokensPass;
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
        self::assertEquals([$polar, $dryFlx], (new SameBrandAndTitleTokensPass($index, new CandidateLimit(10)))->candidatesFor($private, ['28349']));
    }
}
