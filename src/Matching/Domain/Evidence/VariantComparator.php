<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares the normalised variants of a pair. The same variant agrees; two different numbers conflict.
 * Letter sizes compare as ranges: ranges that cannot overlap conflict, overlapping ones are unknown.
 * Without a variant on either side, the evidence is unknown.
 */
final readonly class VariantComparator implements Comparator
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

        if ($privateVariant->isNumber() && $publicVariant->isNumber()) {
            return VariantEvidence::conflict();
        }

        $privateSizes = $privateVariant->letterSizeRange();
        $publicSizes = $publicVariant->letterSizeRange();
        if ($privateSizes !== null && $publicSizes !== null) {
            return $privateSizes->overlaps($publicSizes) ? VariantEvidence::unknown() : VariantEvidence::conflict();
        }

        return VariantEvidence::unknown();
    }
}
