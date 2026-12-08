<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Policy over all the decided candidates of one private product: several connections in one rival store stay
 * connections only when they are all equivalent offers of each other (D-012). Otherwise they are all demoted to
 * suggestions.
 */
final readonly class AmbiguityGuard
{
    public function __construct(
        private EquivalentOffers $equivalentOffers,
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
            if (!$this->areEquivalentOffers($connected)) {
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
                    PairDecision::suggestion('several connections in one rival store'),
                    $candidate->score,
                )
                : $candidate;
        }

        return $decided;
    }

    /**
     * Every pair is compared: title similarity is not transitive, so two products close to a third can still differ.
     * The connections of one store are bounded by K per pass, so the pairs stay few.
     *
     * @param list<PublicProduct> $connected
     */
    private function areEquivalentOffers(array $connected): bool
    {
        foreach ($connected as $index => $product) {
            foreach (array_slice($connected, $index + 1) as $other) {
                if (!$this->equivalentOffers->areEquivalent($product, $other)) {
                    return false;
                }
            }
        }

        return true;
    }
}
