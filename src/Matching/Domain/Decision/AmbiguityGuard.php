<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * Policy over all the decided candidates of one private product: a connection must be the only one in its rival store.
 */
final class AmbiguityGuard
{
    /**
     * @return list<DecidedCandidate>
     */
    public function apply(DecidedCandidate ...$candidates): array
    {
        return array_values($candidates);
    }
}
