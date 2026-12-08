<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Specification: two public products in one store are equivalent offers of the same product, e.g. two sellers on a
 * marketplace, so both can be connected to the same private product (D-012). They must share a GTIN, have the same
 * brand, have no variant conflict, and have titles at least as similar as the equivalence threshold.
 */
final readonly class EquivalentOffers
{
    public function __construct(
        private EquivalenceThreshold $threshold,
    ) {
    }

    public function areEquivalent(PublicProduct $one, PublicProduct $other): bool
    {
        return $one->gtinClaims->sharesAGtinWith($other->gtinClaims)
            && self::haveTheSameBrand($one, $other)
            && !self::haveConflictingVariants($one, $other)
            && $one->titleTokens->similarityTo($other->titleTokens) >= $this->threshold->value;
    }

    private static function haveTheSameBrand(PublicProduct $one, PublicProduct $other): bool
    {
        return $one->brand !== null && $other->brand !== null && $one->brand->value === $other->brand->value;
    }

    private static function haveConflictingVariants(PublicProduct $one, PublicProduct $other): bool
    {
        return $one->variant !== null && $other->variant !== null && $one->variant->conflictsWith($other->variant);
    }
}
