<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares one evidence kind of a pair (Strategy). One comparator per kind, so a new kind is a new comparator.
 */
interface Comparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): Evidence;
}
