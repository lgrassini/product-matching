<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * Specification: which private products are matched. Today, active products only: an inactive one is no longer
 * sold by the customer. The loader asks it, so the rule stays in the domain.
 */
final readonly class MatchingEligibility
{
    public function isSatisfiedBy(PrivateProduct $product): bool
    {
        return $product->active;
    }
}
