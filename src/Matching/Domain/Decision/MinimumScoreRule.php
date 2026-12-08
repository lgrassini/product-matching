<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * Rule 5, the last one: it always decides. A pair whose score reaches the minimum is a suggestion, otherwise a non-match.
 */
final readonly class MinimumScoreRule implements ConfidenceRule
{
    public function __construct(
        private Score $minimumScore,
    ) {
    }

    public function decide(PairEvidence $pairEvidence, Score $score): PairDecision
    {
        return $score->isAtLeast($this->minimumScore)
            ? PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision)
            : PairDecision::nonMatch('score below the minimum', MatchingMethod::AutomatedDecision);
    }
}
