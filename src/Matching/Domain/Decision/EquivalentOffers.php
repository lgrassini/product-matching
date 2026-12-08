<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Specification: two public products in one store are equivalent offers of the same product, e.g. two sellers on a
 * marketplace, so both can be connected to the same private product (D-012).
 */
final readonly class EquivalentOffers
{
    public function __construct(
        private EquivalenceThreshold $threshold,
    ) {
    }

    public function areEquivalent(PublicProduct $one, PublicProduct $other): bool
    {
        return $one->titleTokens->similarityTo($other->titleTokens) >= $this->threshold->value;
    }
}
