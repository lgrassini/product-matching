<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * How a match was produced, set by the rule that decided it (D-019). A deterministic rule decides from identifiers
 * and fixed checks, without the score; an automated decision compares the score with the minimum score.
 * Manual matches come from match review, which is designed only.
 */
enum MatchingMethod
{
    case DeterministicRule;
    case AutomatedDecision;
}
