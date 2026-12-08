<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Review;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\MissingReviewSnapshot;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Infrastructure\Review\InMemoryReviewSnapshots;

final class InMemoryReviewSnapshotsTest extends TestCase
{
    public function testAPublicProductWithNoSnapshotIsReported(): void
    {
        // Buff Polar's identity in store 28349. A matched product with no review data means ingestion lost it.
        $this->expectException(MissingReviewSnapshot::class);
        $this->expectExceptionMessage('No review snapshot for public product ["28349","100072",""].');

        (new InMemoryReviewSnapshots())->of(new ProductIdentity('28349', '100072', ''));
    }
}
