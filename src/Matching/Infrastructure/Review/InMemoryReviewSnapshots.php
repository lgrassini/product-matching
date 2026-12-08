<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Review;

use ProductMatching\Matching\Domain\Decision\MissingReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshots;
use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * Review snapshots kept in memory, keyed by public product identity.
 */
final class InMemoryReviewSnapshots implements ReviewSnapshots
{
    /** @var array<string, ReviewSnapshot> */
    private array $snapshots = [];

    public function add(ProductIdentity $publicIdentity, ReviewSnapshot $snapshot): void
    {
        $this->snapshots[$publicIdentity->key()] = $snapshot;
    }

    public function of(ProductIdentity $publicIdentity): ReviewSnapshot
    {
        return $this->snapshots[$publicIdentity->key()] ?? throw MissingReviewSnapshot::for($publicIdentity);
    }
}
