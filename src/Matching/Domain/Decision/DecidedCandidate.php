<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * A candidate public product with its pair decision and score.
 */
final readonly class DecidedCandidate
{
    public function __construct(
        public ProductIdentity $publicProduct,
        public PairDecision $decision,
        public Score $score,
    ) {
    }
}
