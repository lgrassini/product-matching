<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares the normalised variants of a pair. The same variant agrees.
 */
final readonly class VariantComparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): VariantEvidence
    {
        $privateVariant = $private->variant;
        $publicVariant = $public->variant;
        if ($privateVariant === null || $publicVariant === null) {
            return VariantEvidence::unknown();
        }

        if ($privateVariant->value === $publicVariant->value) {
            return VariantEvidence::agree();
        }

        return VariantEvidence::unknown();
    }
}
