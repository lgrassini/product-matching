<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * Rule 3: a GTIN agreement whose trust level reaches the configured minimum is a connection.
 */
final readonly class TrustedGtinRule implements ConfidenceRule
{
    public function __construct(
        private TrustLevel $minimumTrust,
    ) {
    }

    public function decide(PairEvidence $pairEvidence, Score $score): ?PairDecision
    {
        $gtin = $pairEvidence->get(GtinEvidence::class);
        if ($gtin->agreement !== Agreement::Agree || $gtin->trustLevel?->isAtLeast($this->minimumTrust) !== true) {
            return null;
        }

        return PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule);
    }
}
