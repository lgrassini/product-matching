<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\Evidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * The weighted average of the known evidence. Unknown evidence is left out, so it neither helps nor hurts.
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

        return new Score($weightedSupport / $knownWeight);
    }
}
