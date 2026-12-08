<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Index;

use ProductMatching\Matching\Domain\Candidate\ProductIndex;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * The product index held in memory, built once per run: public products by store, then by GTIN.
 */
final class InMemoryProductIndex implements ProductIndex
{
    /** @var array<string, array<string, list<PublicProduct>>> */
    private array $byStoreAndGtin = [];

    public function add(PublicProduct $product): void
    {
        foreach ($product->gtinClaims as $claim) {
            $this->byStoreAndGtin[$product->identity->storeId][$claim->gtin->value][] = $product;
        }
    }

    public function withGtin(string $storeId, Gtin $gtin): array
    {
        return $this->byStoreAndGtin[$storeId][$gtin->value] ?? [];
    }
}
