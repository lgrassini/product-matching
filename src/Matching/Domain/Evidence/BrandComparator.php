<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares the normalised brands of a pair. The same brand agrees. A sub-brand of the other is unknown:
 * related by name, but not proven to be the same company ("Brooks" and "Brooks Brothers"). Any other brand conflicts.
 * Without a brand on either side, the evidence is unknown.
 */
final readonly class BrandComparator implements Comparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): BrandEvidence
    {
        $privateBrand = $private->brand;
        $publicBrand = $public->brand;
        if ($privateBrand === null || $publicBrand === null) {
            return BrandEvidence::unknown();
        }

        if ($privateBrand->value === $publicBrand->value) {
            return BrandEvidence::agree();
        }

        if ($privateBrand->isSubBrandOf($publicBrand) || $publicBrand->isSubBrandOf($privateBrand)) {
            return BrandEvidence::unknown();
        }

        return BrandEvidence::conflict();
    }
}
