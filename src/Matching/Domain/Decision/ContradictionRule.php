<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Evidence\VariantEvidence;

/**
 * Rule 1: a brand or variant conflict is a hard contradiction, so the pair is a non-match.
 */
final readonly class ContradictionRule implements ConfidenceRule
{
    public function decide(PairEvidence $pairEvidence, Score $score): ?PairDecision
    {
        if ($pairEvidence->get(BrandEvidence::class)->agreement === Agreement::Conflict) {
            return PairDecision::nonMatch('brand conflict', MatchingMethod::DeterministicRule);
        }

        if ($pairEvidence->get(VariantEvidence::class)->agreement === Agreement::Conflict) {
            return PairDecision::nonMatch('variant conflict', MatchingMethod::DeterministicRule);
        }

        return null;
    }
}
