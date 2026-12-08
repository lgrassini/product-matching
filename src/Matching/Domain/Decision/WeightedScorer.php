<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\Evidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * The weighted average of the known evidence. Unknown evidence is left out, so it neither helps nor hurts.
 * With no known weighted evidence the score is 0: nothing supports the pair.
 * The weights are configuration, one per evidence kind.
 */
final readonly class WeightedScorer implements Scorer
{
    /**
     * @param array<class-string<Evidence>, float> $weights
     */
    public function __construct(
        private array $weights,
    ) {
        if ($weights === []) {
            throw InvalidWeights::none();
        }

        foreach ($weights as $kind => $weight) {
            if ($weight <= 0.0) {
                throw InvalidWeights::notPositive($kind, $weight);
            }
        }
    }

    public function score(PairEvidence $pairEvidence): Score
    {
        $weightedSupport = 0.0;
        $knownWeight = 0.0;
        foreach ($this->weights as $kind => $weight) {
            $support = $pairEvidence->get($kind)->support();
            if ($support === null) {
                continue;
            }
            $weightedSupport += $weight * $support;
            $knownWeight += $weight;
        }

        if ($knownWeight === 0.0) {
            return new Score(0.0);
        }

        return new Score($weightedSupport / $knownWeight);
    }
}
