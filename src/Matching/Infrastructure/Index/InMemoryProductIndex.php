<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Index;

use ProductMatching\Matching\Domain\Candidate\ProductIndex;
use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * The product index held in memory, built once per run: public products by store, then by GTIN
 * or by brand and title token.
 */
final class InMemoryProductIndex implements ProductIndex
{
    /** @var array<string, array<string, list<PublicProduct>>> */
    private array $byStoreAndGtin = [];

    /** @var array<string, array<string, array<string, list<PublicProduct>>>> */
    private array $byStoreBrandAndToken = [];

    public function add(PublicProduct $product): void
    {
        foreach ($product->gtinClaims as $claim) {
            $this->byStoreAndGtin[$product->identity->storeId][$claim->gtin->value][] = $product;
        }

        if ($product->brand !== null) {
            foreach ($product->titleTokens->tokens as $token) {
                $this->byStoreBrandAndToken[$product->identity->storeId][$product->brand->value][$token][] = $product;
            }
        }
    }

    public function withGtin(string $storeId, Gtin $gtin): array
    {
        return $this->byStoreAndGtin[$storeId][$gtin->value] ?? [];
    }

    public function withBrandAndTitleToken(string $storeId, Brand $brand, string $token): array
    {
        return $this->byStoreBrandAndToken[$storeId][$brand->value][$token] ?? [];
    }

    public function countWithBrandAndTitleToken(string $storeId, Brand $brand, string $token): int
    {
        return count($this->byStoreBrandAndToken[$storeId][$brand->value][$token] ?? []);
    }
}
