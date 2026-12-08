<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * Policy over all the decided candidates of one private product: a connection must be the only one in its rival store.
 * Several connections in one store are all demoted to suggestions. Equivalent offers are designed only.
 */
final class AmbiguityGuard
{
    /**
     * @return list<DecidedCandidate>
     */
    public function apply(DecidedCandidate ...$candidates): array
    {
        $connectionsPerStore = [];
        foreach ($candidates as $candidate) {
            if ($candidate->decision->kind === PairDecisionKind::Connection) {
                $store = $candidate->publicProduct->storeId;
                $connectionsPerStore[$store] = ($connectionsPerStore[$store] ?? 0) + 1;
            }
        }

        $decided = [];
        foreach ($candidates as $candidate) {
            $isAmbiguous = $candidate->decision->kind === PairDecisionKind::Connection
                && $connectionsPerStore[$candidate->publicProduct->storeId] > 1;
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
}
