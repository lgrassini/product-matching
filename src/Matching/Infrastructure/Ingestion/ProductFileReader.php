<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Candidate\CandidateEligibility;
use ProductMatching\Matching\Domain\Product\InvalidProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Streams the rows of a file into products through the translator. A row whose identity is missing or invalid
 * is set aside, and reading continues. Only public products the candidate eligibility rule accepts are read.
 */
final readonly class ProductFileReader
{
    public function __construct(
        private CsvFileReader $csvFileReader,
        private ProductTranslator $translator,
        private SetAsideRows $setAsideRows,
        private CandidateEligibility $candidateEligibility,
    ) {
    }

    /**
     * @return \Generator<int, PublicProduct>
     */
    public function eligiblePublicProducts(): \Generator
    {
        foreach ($this->csvFileReader->rows() as $row) {
            try {
                $product = $this->translator->toPublicProduct($row);
            } catch (InvalidProductIdentity) {
                $this->setAsideRows->add(SetAsideReason::InvalidIdentity);
                continue;
            }

            if ($this->candidateEligibility->isSatisfiedBy($product)) {
                yield $product;
            }
        }
    }
}
