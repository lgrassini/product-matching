<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Index;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Infrastructure\Index\InMemoryProductIndex;
use ProductMatching\Tests\Builder\ProductBuilder;

final class InMemoryProductIndexTest extends TestCase
{
    public function testItFindsThePublicProductsWithAGtinInOneStore(): void
    {
        // The two Buff neck warmers sharing one EAN in store 28349. The product in store 28843 is made up.
        $dryFlx = ProductBuilder::aProduct()->withIdentity('28349', '100044')->withGtin('08428927369161')->buildPublic();
        $polar = ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->buildPublic();
        $otherStore = ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar')->withGtin('08428927369161')->buildPublic();
        $otherGtin = ProductBuilder::aProduct()->withIdentity('28349', '100100')->withGtin('07613418016988')->buildPublic();

        $index = new InMemoryProductIndex();
        $index->add($dryFlx);
        $index->add($polar);
        $index->add($otherStore);
        $index->add($otherGtin);

        self::assertEquals([$dryFlx, $polar], $index->withGtin('28349', new Gtin('08428927369161')));
    }
}
