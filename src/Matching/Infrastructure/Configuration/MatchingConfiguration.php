<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Configuration;

use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\MinimumTitleSimilarity;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Evidence\Evidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * The thresholds and limits of one matching run, read once from the matching configuration file.
 */
final readonly class MatchingConfiguration
{
    /**
     * @param array<class-string<Evidence>, float> $weights
     */
    public function __construct(
        public CandidateLimit $candidateLimit,
        public FrequentTokenCutoff $frequentTokenCutoff,
        public array $weights,
        public Score $minimumScore,
        public TrustLevel $minimumTrust,
        public MinimumTitleSimilarity $minimumTitleSimilarity,
        public EquivalenceThreshold $equivalenceThreshold,
        public SuggestionLimit $suggestionLimit,
        public PolicyVersion $policyVersion,
    ) {
    }
}
