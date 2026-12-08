<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * A candidate public product with its pair decision and score.
 */
final readonly class DecidedCandidate
{
    public function __construct(
        public PublicProduct $publicProduct,
        public PairDecision $decision,
        public Score $score,
    ) {
    }
}
