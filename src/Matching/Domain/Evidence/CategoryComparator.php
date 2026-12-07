<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares the category tags of a pair. Stores file products differently, so a low overlap is never a conflict.
 */
final readonly class CategoryComparator implements Comparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): CategoryEvidence
    {
        return new CategoryEvidence($private->categoryTags->overlapWith($public->categoryTags));
    }
}
