<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * Reads the review snapshot of a public product, only for the products that become matches (port, D-018).
 */
interface ReviewSnapshots
{
    /**
     * @throws MissingReviewSnapshot
     */
    public function of(ProductIdentity $publicIdentity): ReviewSnapshot;
}
