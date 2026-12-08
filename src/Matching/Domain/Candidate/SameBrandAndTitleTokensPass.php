<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\PrivateProduct;

/**
 * Pass B: the public products of the same brand that share title tokens with the private product, ranked by how many
 * tokens they share, at most K per rival store. A private product without a brand has no candidates from this pass.
 * A token found in more products of the brand in the store than the frequent-token cutoff is skipped: it no longer
 * tells products apart, and its list is the longest to read. If every shared token is that frequent, the rarest ones
 * are still used, so the cutoff never leaves a product without candidates from this pass.
 */
final readonly class SameBrandAndTitleTokensPass implements CandidateGenerator
{
    private const string SOURCE = 'same brand and title tokens';

    public function __construct(
        private ProductIndex $index,
        private CandidateLimit $limit,
        private FrequentTokenCutoff $frequentTokenCutoff,
    ) {
    }

    public function candidatesFor(PrivateProduct $product, array $rivalStoreIds): array
    {
        $candidates = [];
        foreach ($rivalStoreIds as $storeId) {
            array_push($candidates, ...array_slice($this->rankedInStore($product, $storeId), 0, $this->limit->value));
        }

        return $candidates;
    }

    /**
     * @return list<Candidate>
     */
    private function rankedInStore(PrivateProduct $product, string $storeId): array
    {
        if ($product->brand === null) {
            return [];
        }

        $products = [];
        $sharedTokens = [];
        foreach ($this->tokensToLookUp($product, $product->brand, $storeId) as $token) {
            foreach ($this->index->withBrandAndTitleToken($storeId, $product->brand, $token) as $candidate) {
                $key = $candidate->identity->key();
                $products[$key] = $candidate;
                $sharedTokens[$key] = ($sharedTokens[$key] ?? 0) + 1;
            }
        }

        arsort($sharedTokens);

        return array_map(
            static fn (string $key): Candidate => new Candidate($products[$key], new CandidateSource(self::SOURCE)),
            array_keys($sharedTokens),
        );
    }

    /**
     * The title tokens the private product shares with the brand's products in the store, without the frequent ones;
     * or, if every shared token is frequent, the rarest ones.
     *
     * @return list<string>
     */
    private function tokensToLookUp(PrivateProduct $product, Brand $brand, string $storeId): array
    {
        $shared = [];
        foreach ($product->titleTokens->tokens as $token) {
            $count = $this->index->countWithBrandAndTitleToken($storeId, $brand, $token);
            if ($count > 0) {
                $shared[] = ['token' => $token, 'count' => $count];
            }
        }

        if ($shared === []) {
            return [];
        }

        $rare = array_filter($shared, fn (array $token): bool => $token['count'] <= $this->frequentTokenCutoff->value);
        if ($rare === []) {
            $fewest = min(array_column($shared, 'count'));
            $rare = array_filter($shared, static fn (array $token): bool => $token['count'] === $fewest);
        }

        return array_column($rare, 'token');
    }
}
