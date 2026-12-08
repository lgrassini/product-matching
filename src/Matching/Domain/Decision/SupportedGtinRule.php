<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * Rule 4: a less trusted GTIN agreement (e.g. inferred) is a connection only when the brand agrees
 * and the titles reach the configured similarity. A GTIN derived from a REF never qualifies.
 */
final readonly class SupportedGtinRule implements ConfidenceRule
{
    public function __construct(
        private MinimumTitleSimilarity $minimumTitleSimilarity,
    ) {
    }

    public function decide(PairEvidence $pairEvidence, Score $score): ?PairDecision
    {
        $gtin = $pairEvidence->get(GtinEvidence::class);
        $supported = $gtin->agreement === Agreement::Agree
            && $gtin->trustLevel?->isAtLeast(TrustLevel::Inferred) === true
            && $pairEvidence->get(BrandEvidence::class)->agreement === Agreement::Agree
            && $pairEvidence->get(TitleEvidence::class)->similarity >= $this->minimumTitleSimilarity->value;

        return $supported ? PairDecision::connection('less trusted GTIN agrees, with the brand and a similar title', MatchingMethod::DeterministicRule) : null;
    }
}
