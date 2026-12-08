<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * A match: a connection or a suggestion linking a private product to a public product, with its decision, the passes
 * that found it, its evidence, its score, when it was matched, the policy version that decided it and the public data
 * a reviewer needs.
 * Named ProductMatch because match is a PHP keyword.
 */
final readonly class ProductMatch
{
    public function __construct(
        public MatchIdentity $identity,
        public PairDecision $decision,
        public CandidateSource $source,
        public PairEvidence $evidence,
        public Score $score,
        public \DateTimeImmutable $matchedAt,
        public PolicyVersion $policyVersion,
        public ReviewSnapshot $reviewSnapshot,
    ) {
    }
}
