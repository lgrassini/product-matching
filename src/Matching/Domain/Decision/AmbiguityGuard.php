<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * Policy over all the decided candidates of one private product: several connections in one rival store stay
 * connections only when they are all equivalent offers of each other (D-012). Otherwise they are all demoted to
 * suggestions.
 */
final readonly class AmbiguityGuard
{
    /**
     * @param EquivalentOffers $equivalentOffers public, so the connections it keeps are checked with the same rule
     */
    public function __construct(
        public EquivalentOffers $equivalentOffers,
    ) {
    }

    /**
     * @return list<DecidedCandidate>
     */
    public function apply(DecidedCandidate ...$candidates): array
    {
        $connectionsPerStore = [];
        foreach ($candidates as $candidate) {
            if ($candidate->decision->isConnection()) {
                $connectionsPerStore[$candidate->publicProduct->identity->storeId][] = $candidate->publicProduct;
            }
        }

        $ambiguousStores = [];
        foreach ($connectionsPerStore as $store => $connected) {
            if (!$this->equivalentOffers->areAllEquivalent(...$connected)) {
                $ambiguousStores[$store] = true;
            }
        }

        $decided = [];
        foreach ($candidates as $candidate) {
            $isAmbiguous = $candidate->decision->isConnection()
                && isset($ambiguousStores[$candidate->publicProduct->identity->storeId]);
            $decided[] = $isAmbiguous
                ? new DecidedCandidate(
                    $candidate->publicProduct,
                    PairDecision::suggestion('several connections in one rival store', MatchingMethod::DeterministicRule),
                    $candidate->score,
                )
                : $candidate;
        }

        return $decided;
    }
}
