<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Builder;

use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Infrastructure\Index\InMemoryProductIndex;
use ProductMatching\Matching\Infrastructure\Review\InMemoryReviewSnapshots;

/**
 * The public products of a test, both in the product index and with their review snapshots, as ingestion would
 * leave them. A product added without a snapshot gets a made-up one titled with its code.
 */
final class PublicCatalogue
{
    public readonly InMemoryProductIndex $index;

    public readonly InMemoryReviewSnapshots $snapshots;

    public function __construct()
    {
        $this->index = new InMemoryProductIndex();
        $this->snapshots = new InMemoryReviewSnapshots();
    }

    public function add(PublicProduct $product, ?ReviewSnapshot $snapshot = null): void
    {
        $this->index->add($product);
        $this->snapshots->add($product->identity, $snapshot ?? new ReviewSnapshot($product->identity->code, '', '', '', ''));
    }
}
