<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Pass B: the public products of the same brand that share title tokens with the private product, in the rival stores,
 * ranked by how many tokens they share. A private product without a brand has no candidates from this pass.
 */
final readonly class SameBrandAndTitleTokensPass implements CandidateGenerator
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
        if ($product->brand === null) {
            return [];
        }

        $products = [];
        $sharedTokens = [];
        foreach ($rivalStoreIds as $storeId) {
            foreach ($product->titleTokens->tokens as $token) {
                foreach ($this->index->withBrandAndTitleToken($storeId, $product->brand, $token) as $candidate) {
                    $key = self::keyOf($candidate->identity);
                    $products[$key] = $candidate;
                    $sharedTokens[$key] = ($sharedTokens[$key] ?? 0) + 1;
                }
            }
        }

        arsort($sharedTokens);

        return array_map(
            static fn (string $key): PublicProduct => $products[$key],
            array_keys($sharedTokens),
        );
    }

    private static function keyOf(ProductIdentity $identity): string
    {
        return json_encode([$identity->storeId, $identity->code, $identity->subCode], JSON_THROW_ON_ERROR);
    }
}
