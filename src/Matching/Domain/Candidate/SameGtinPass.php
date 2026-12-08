<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PrivateProduct;

/**
 * Pass A: the public products that share a GTIN with the private product, at most K per rival store.
 * Restricted circulation numbers are not looked up: they are not globally unique.
 * A product sharing several GTINs takes one slot.
 */
final readonly class SameGtinPass implements CandidateGenerator
{
    private const string SOURCE = 'same GTIN';

    public function __construct(
        private ProductIndex $index,
        private CandidateLimit $limit,
    ) {
    }

    public function candidatesFor(PrivateProduct $product, array $rivalStoreIds): array
    {
        $candidates = [];
        foreach ($rivalStoreIds as $storeId) {
            $found = [];
            foreach ($product->gtinClaims->withoutRestrictedCirculationNumbers() as $claim) {
                foreach ($this->index->withGtin($storeId, $claim->gtin) as $publicProduct) {
                    $found[] = new Candidate($publicProduct, new CandidateSource(self::SOURCE));
                }
            }
            $inStore = (new Candidates(...$found))->toList();
            array_push($candidates, ...array_slice($inStore, 0, $this->limit->value));
        }

        return $candidates;
    }
}
