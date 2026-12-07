<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * One rule of the confidence policy (Chain of Responsibility). It decides the pair, or returns null to pass it to the next rule.
 */
interface ConfidenceRule
{
    public function decide(PairEvidence $pairEvidence, Score $score): ?PairDecision;
}
