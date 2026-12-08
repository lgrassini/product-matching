<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Pass A: the public products that share a GTIN with the private product, in the rival stores.
 */
final readonly class SameGtinPass implements CandidateGenerator
{
    public function __construct(
        private ProductIndex $index,
    ) {
    }

    /**
     * @param list<string> $rivalStoreIds
     *
     * @return list<PublicProduct>
     */
    public function candidatesFor(PrivateProduct $product, array $rivalStoreIds): array
    {
        $candidates = [];
        foreach ($rivalStoreIds as $storeId) {
            foreach ($product->gtinClaims as $claim) {
                array_push($candidates, ...$this->index->withGtin($storeId, $claim->gtin));
            }
        }

        return $candidates;
    }
}
