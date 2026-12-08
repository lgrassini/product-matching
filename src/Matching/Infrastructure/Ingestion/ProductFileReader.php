<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Product\InvalidProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Streams the rows of a file into products through the translator. A row whose identity is missing or invalid
 * is set aside, and reading continues.
 */
final readonly class ProductFileReader
{
    public function __construct(
        private CsvFileReader $csvFileReader,
        private ProductTranslator $translator,
        private SetAsideRows $setAsideRows,
    ) {
    }

    /**
     * @return \Generator<int, PublicProduct>
     */
    public function publicProducts(): \Generator
    {
        foreach ($this->csvFileReader->rows() as $row) {
            try {
                $product = $this->translator->toPublicProduct($row);
            } catch (InvalidProductIdentity) {
                $this->setAsideRows->add(SetAsideReason::InvalidIdentity);
                continue;
            }

            yield $product;
        }
    }
}
