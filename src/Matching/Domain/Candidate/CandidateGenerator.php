<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * One pass of candidate generation (Strategy). A new pass is a new class.
 */
interface CandidateGenerator
{
    /**
     * @param list<string> $rivalStoreIds
     *
     * @return list<PublicProduct>
     */
    public function candidatesFor(PrivateProduct $product, array $rivalStoreIds): array;
}
