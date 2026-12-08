<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\CategoryTags;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TitleTokens;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Domain\Product\Variant;
use ProductMatching\Matching\Infrastructure\Ingestion\AttributesParser;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMapping;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductTranslator;

final class ProductTranslatorTest extends TestCase
{
    public function testAPublicRowBecomesAPublicProduct(): void
    {
        // The real row of Merrell MOAB 3 Gore-Tex, size 47, in store 28349 (only the columns the translator reads).
        $row = [
            'StoreID' => '28349',
            'Code' => '165705',
            'SubCode' => '165705-45',
            'Title' => 'Merrell - MOAB 3 Gore-Tex',
            'SubTitle' => '47',
            'Attributes' => 'EAN_DEDUCTED=>00195021856962[|]MPN=>88%">[|]MPN_NORMALIZED=>88[|]#brand#=>Merrell[|]'
                . '#shipping_informed_date#=>2026-09-15[|]#crawl_date#=>2026-09-15 01:07:10[|]',
            'CategoryTags' => 'chaussures homme|randonn?e|merrell|',
            'Active' => '1',
        ];

        self::assertEquals(
            new PublicProduct(
                new ProductIdentity('28349', '165705', '165705-45'),
                new GtinClaims(new GtinClaim(new Gtin('00195021856962'), TrustLevel::Inferred, 'EAN_DEDUCTED')),
                new Brand('Merrell'),
                new TitleTokens('Merrell - MOAB 3 Gore-Tex'),
                new Variant('47'),
                new CategoryTags('chaussures homme|randonn?e|merrell|'),
            ),
            self::translator()->toPublicProduct($row),
        );
    }

    /**
     * Made-up mapping for this test; the full mapping comes from configuration.
     */
    private static function translator(): ProductTranslator
    {
        return new ProductTranslator(
            new AttributesParser(),
            new KeyMapping('#brand#', ['EAN' => TrustLevel::Explicit, 'EAN_DEDUCTED' => TrustLevel::Inferred]),
        );
    }
}
