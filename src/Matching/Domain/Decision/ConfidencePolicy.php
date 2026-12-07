<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * Decides one pair: the first rule that applies decides (Chain of Responsibility).
 * The last rule always decides, so every pair gets a decision.
 */
final readonly class ConfidencePolicy
{
    /**
     * @param list<ConfidenceRule> $rules
     */
    public function __construct(
        private array $rules,
        private MinimumScoreRule $otherwise,
    ) {
    }

    public function decide(PairEvidence $pairEvidence, Score $score): PairDecision
    {
        foreach ($this->rules as $rule) {
            $decision = $rule->decide($pairEvidence, $score);
            if ($decision !== null) {
                return $decision;
            }
        }

        return $this->otherwise->decide($pairEvidence, $score);
    }
}
