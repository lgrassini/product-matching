<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * Rule 2: a GTIN conflict is a doubt, not a proof (one product can carry several GTINs).
 * The pair is a suggestion if its score reaches the minimum, otherwise a non-match. Never a connection.
 */
final readonly class GtinConflictRule implements ConfidenceRule
{
    public function __construct(
        private Score $minimumScore,
    ) {
    }

    public function decide(PairEvidence $pairEvidence, Score $score): ?PairDecision
    {
        if ($pairEvidence->get(GtinEvidence::class)->agreement !== Agreement::Conflict) {
            return null;
        }

        return $score->isAtLeast($this->minimumScore)
            ? PairDecision::suggestion('GTIN conflict, score reaches the minimum', MatchingMethod::AutomatedDecision)
            : PairDecision::nonMatch('GTIN conflict, score below the minimum', MatchingMethod::AutomatedDecision);
    }
}
