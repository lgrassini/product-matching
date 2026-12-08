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

    /**
     * True when every pair is equivalent. Title similarity is not transitive, so two products close to a third can
     * still differ. Callers pass the connections of one store, bounded by K per pass, so the pairs stay few.
     */
    public function areAllEquivalent(PublicProduct ...$products): bool
    {
        $products = array_values($products);
        foreach ($products as $index => $product) {
            foreach (array_slice($products, $index + 1) as $other) {
                if (!$this->areEquivalent($product, $other)) {
                    return false;
                }
            }
        }

        return true;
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
