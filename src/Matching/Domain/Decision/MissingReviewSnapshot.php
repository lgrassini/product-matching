<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * A public product became a match but its review data is missing: ingestion lost it, and the match would be
 * impossible to review.
 */
final class MissingReviewSnapshot extends \DomainException
{
    public static function for(ProductIdentity $publicIdentity): self
    {
        return new self(sprintf('No review snapshot for public product %s.', $publicIdentity->key()));
    }
}
