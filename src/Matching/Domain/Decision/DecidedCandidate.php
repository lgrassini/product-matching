<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * A candidate public product with the passes that found it, its pair evidence, its pair decision and its score.
 */
final readonly class DecidedCandidate
{
    public function __construct(
        public PublicProduct $publicProduct,
        public CandidateSource $source,
        public PairEvidence $evidence,
        public PairDecision $decision,
        public Score $score,
    ) {
    }

    public function withDecision(PairDecision $decision): self
    {
        return new self($this->publicProduct, $this->source, $this->evidence, $decision, $this->score);
    }
}
