<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares the normalised brands of a pair. The same brand agrees; a different brand conflicts.
 */
final readonly class BrandComparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): BrandEvidence
    {
        if ($private->brand->value === $public->brand->value) {
            return BrandEvidence::agree();
        }

        return BrandEvidence::conflict();
    }
}
