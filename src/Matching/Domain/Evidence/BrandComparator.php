<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares the normalised brands of a pair. The same brand agrees. A sub-brand of the other is unknown:
 * related by name, but not proven to be the same company ("Brooks" and "Brooks Brothers"). Any other brand conflicts.
 */
final readonly class BrandComparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): BrandEvidence
    {
        if ($private->brand->value === $public->brand->value) {
            return BrandEvidence::agree();
        }

        if ($private->brand->isSubBrandOf($public->brand) || $public->brand->isSubBrandOf($private->brand)) {
            return BrandEvidence::unknown();
        }

        return BrandEvidence::conflict();
    }
}
