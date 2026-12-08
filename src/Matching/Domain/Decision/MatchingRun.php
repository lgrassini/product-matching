<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * One matching run for one private product: whose it is, when it ran and under which policy version.
 * Every match it proposes carries all three, and the review snapshot of its public product.
 */
final readonly class MatchingRun
{
    public function __construct(
        public ProductIdentity $privateIdentity,
        public \DateTimeImmutable $matchedAt,
        public PolicyVersion $policyVersion,
        private ReviewSnapshots $reviewSnapshots,
    ) {
    }

    public function match(DecidedCandidate $candidate): ProductMatch
    {
        return new ProductMatch(
            new MatchIdentity($this->privateIdentity, $candidate->publicProduct->identity),
            $candidate->decision,
            $candidate->source,
            $candidate->evidence,
            $candidate->score,
            $this->matchedAt,
            $this->policyVersion,
            $this->reviewSnapshots->of($candidate->publicProduct->identity),
        );
    }
}
