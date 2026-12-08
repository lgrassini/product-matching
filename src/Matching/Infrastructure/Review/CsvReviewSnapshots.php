<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Review;

use ProductMatching\Matching\Domain\Decision\MissingReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshots;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Infrastructure\Ingestion\CsvFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductTranslator;

/**
 * Review snapshots read back from the public file: only each product's row offset is kept, and the row is read
 * again when a match needs it, so memory holds one number per public product (D-018).
 */
final class CsvReviewSnapshots implements ReviewSnapshots
{
    /** @var array<string, int> public identity key => byte offset of its row */
    private array $offsets = [];

    public function __construct(
        private readonly CsvFileReader $file,
        private readonly ProductTranslator $translator,
    ) {
    }

    public function add(ProductIdentity $publicIdentity, int $offset): void
    {
        $this->offsets[$publicIdentity->key()] = $offset;
    }

    public function of(ProductIdentity $publicIdentity): ReviewSnapshot
    {
        $offset = $this->offsets[$publicIdentity->key()] ?? throw MissingReviewSnapshot::for($publicIdentity);

        return $this->translator->toReviewSnapshot($this->file->rowAt($offset));
    }
}
