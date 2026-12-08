<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * (PrivateStoreID, PrivateCode, PrivateSubCode, PublicStoreID, PublicCode, PublicSubCode): the two product identities a match links.
 */
final readonly class MatchIdentity
{
    public function __construct(
        public ProductIdentity $privateIdentity,
        public ProductIdentity $publicIdentity,
    ) {
    }
}
