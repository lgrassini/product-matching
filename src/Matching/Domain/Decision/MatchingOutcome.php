<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The result of one matching run for one private product: its new connections and its ranked suggestions,
 * each with a reason. Non-matches are dropped. For a rival store with neither, it tells whether no candidate was found
 * or every candidate was a non-match. Built once, never changed.
 */
final readonly class MatchingOutcome
{
    /**
     * @param list<string> $rivalStoresWithoutCandidates
     * @param list<string> $rivalStoresWithOnlyNonMatches
     */
    private function __construct(
        private Connections $connections,
        private Suggestions $suggestions,
        private array $rivalStoresWithoutCandidates,
        private array $rivalStoresWithOnlyNonMatches,
    ) {
    }

    /**
     * @param list<string> $rivalStoreIds
     */
    public static function of(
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
            new Connections($equivalentOffers, ...$connections),
            new Suggestions($suggestionLimit, ...$suggestions),
            $withoutCandidates,
            $withOnlyNonMatches,
        );
    }

    /**
     * @return list<DecidedCandidate>
     */
    public function connections(): array
    {
        return $this->connections->toList();
    }

    /**
     * @return list<DecidedCandidate>
     */
    public function suggestions(): array
    {
        return $this->suggestions->toList();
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
}
