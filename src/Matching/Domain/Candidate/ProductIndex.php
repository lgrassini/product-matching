<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Driven port: the product index over public products, per store. Candidate generation looks it up.
 */
interface ProductIndex
{
    public function add(PublicProduct $product): void;

    /**
     * @return list<PublicProduct>
     */
    public function withGtin(string $storeId, Gtin $gtin): array;

    /**
     * @return list<PublicProduct>
     */
    public function withBrandAndTitleToken(string $storeId, Brand $brand, string $token): array;

    /**
     * How many public products of the brand in the store have the title token: the token count pass B compares with
     * the frequent-token cutoff.
     */
    public function countWithBrandAndTitleToken(string $storeId, Brand $brand, string $token): int;
}
