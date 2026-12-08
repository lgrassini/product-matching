<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * The result of one matching run for one private product: its new connections and its ranked suggestions,
 * each linking the private product to a public product, with a reason. Non-matches are dropped. For a rival store with neither, it tells whether no candidate was found
 * or every candidate was a non-match. Built once, never changed.
 */
final readonly class MatchingOutcome
{
    /**
     * @param list<ProductMatch> $connections
     * @param list<ProductMatch> $suggestions
     * @param list<string> $rivalStoresWithoutCandidates
     * @param list<string> $rivalStoresWithOnlyNonMatches
     */
    private function __construct(
        private array $connections,
        private array $suggestions,
        private array $rivalStoresWithoutCandidates,
        private array $rivalStoresWithOnlyNonMatches,
    ) {
    }

    /**
     * @param list<string> $rivalStoreIds
     */
    public static function of(
        ProductIdentity $privateIdentity,
        \DateTimeImmutable $matchedAt,
        PolicyVersion $policyVersion,
        SuggestionLimit $suggestionLimit,
        EquivalentOffers $equivalentOffers,
        array $rivalStoreIds,
        DecidedCandidate ...$decided,
    ): self
    {
        $connections = [];
        $suggestions = [];
        $storesWithCandidates = [];
        $storesWithMatches = [];
        foreach ($decided as $candidate) {
            $store = $candidate->publicProduct->identity->storeId;
            $storesWithCandidates[$store] = true;
            if ($candidate->decision->isConnection()) {
                $connections[] = $candidate;
                $storesWithMatches[$store] = true;
            } elseif ($candidate->decision->isSuggestion()) {
                $suggestions[] = $candidate;
                $storesWithMatches[$store] = true;
            }
        }

        $withoutCandidates = [];
        $withOnlyNonMatches = [];
        foreach ($rivalStoreIds as $store) {
            if (!isset($storesWithCandidates[$store])) {
                $withoutCandidates[] = $store;
            } elseif (!isset($storesWithMatches[$store])) {
                $withOnlyNonMatches[] = $store;
            }
        }

        return new self(
            self::matches($privateIdentity, $matchedAt, $policyVersion, (new Connections($equivalentOffers, ...$connections))->toList()),
            self::matches($privateIdentity, $matchedAt, $policyVersion, (new Suggestions($suggestionLimit, ...$suggestions))->toList()),
            $withoutCandidates,
            $withOnlyNonMatches,
        );
    }

    /**
     * @return list<ProductMatch>
     */
    public function connections(): array
    {
        return $this->connections;
    }

    /**
     * @return list<ProductMatch>
     */
    public function suggestions(): array
    {
        return $this->suggestions;
    }

    /**
     * @return list<string>
     */
    public function rivalStoresWithoutCandidates(): array
    {
        return $this->rivalStoresWithoutCandidates;
    }

    /**
     * @return list<string>
     */
    public function rivalStoresWithOnlyNonMatches(): array
    {
        return $this->rivalStoresWithOnlyNonMatches;
    }

    /**
     * @param list<DecidedCandidate> $decided
     *
     * @return list<ProductMatch>
     */
    private static function matches(ProductIdentity $privateIdentity, \DateTimeImmutable $matchedAt, PolicyVersion $policyVersion, array $decided): array
    {
        return array_map(
            static fn (DecidedCandidate $candidate): ProductMatch => new ProductMatch(
                new MatchIdentity($privateIdentity, $candidate->publicProduct->identity),
                $candidate->decision,
                $candidate->source,
                $candidate->evidence,
                $candidate->score,
                $matchedAt,
                $policyVersion,
            ),
            $decided,
        );
    }
}
