<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\Ingestion\AttributesParser;

final class AttributesParserTest extends TestCase
{
    public function testItReadsEveryEntryInOrderAndKeepsRepeatedKeys(): void
    {
        // The real Attributes of Buff DryFlx (store 28349, code 100044): three EAN entries and a junk MPN.
        $attributes = '#brand#=>Buff[|]EAN=>08428927369161[|]REF=>100072[|]MPN=>Livraison en 1 jour ouvr?[|]'
            . 'MPN_NORMALIZED=>Livraisonen1jourouvr[|]#shipping_informed_date#=>2026-10-16[|]'
            . '#crawl_date#=>2026-10-16 06:00:27[|]#requests_no#=>2[|]EAN=>07613418016988[|]EAN=>07613418016964[|]';

        self::assertSame([
            ['#brand#', 'Buff'],
            ['EAN', '08428927369161'],
            ['REF', '100072'],
            ['MPN', 'Livraison en 1 jour ouvr?'],
            ['MPN_NORMALIZED', 'Livraisonen1jourouvr'],
            ['#shipping_informed_date#', '2026-10-16'],
            ['#crawl_date#', '2026-10-16 06:00:27'],
            ['#requests_no#', '2'],
            ['EAN', '07613418016988'],
            ['EAN', '07613418016964'],
        ], (new AttributesParser())->parse($attributes));
    }
}
