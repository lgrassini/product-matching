<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Specification: which public products may become candidates. Today, active products only.
 * The loader asks it, so the rule stays in the domain.
 */
final readonly class CandidateEligibility
{
    public function isSatisfiedBy(PublicProduct $product): bool
    {
        return $product->active;
    }
}
