<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Pass A: the public products that share a GTIN with the private product, at most K per rival store.
 * Restricted circulation numbers are not looked up: they are not globally unique.
 */
final readonly class SameGtinPass implements CandidateGenerator
{
    public function __construct(
        private ProductIndex $index,
        private CandidateLimit $limit,
    ) {
    }

    public function candidatesFor(PrivateProduct $product, array $rivalStoreIds): array
    {
        $candidates = [];
        foreach ($rivalStoreIds as $storeId) {
            $inStore = [];
            foreach ($product->gtinClaims->withoutRestrictedCirculationNumbers() as $claim) {
                array_push($inStore, ...$this->index->withGtin($storeId, $claim->gtin));
            }
            array_push($candidates, ...array_slice($inStore, 0, $this->limit->value));
        }

        return $candidates;
    }
}
