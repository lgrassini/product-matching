<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Candidate\CandidateEligibility;
use ProductMatching\Matching\Domain\Product\InvalidProductIdentity;
use ProductMatching\Matching\Domain\Product\MatchingEligibility;
use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Streams the rows of a file into products through the translator. A row whose identity is missing or invalid
 * is set aside, and reading continues. Only public products the candidate eligibility rule accepts, and private
 * products the matching eligibility rule accepts, are read.
 */
final readonly class ProductFileReader
{
    public function __construct(
        private CsvFileReader $csvFileReader,
        private ProductTranslator $translator,
        private SetAsideRows $setAsideRows,
        private CandidateEligibility $candidateEligibility,
        private MatchingEligibility $matchingEligibility,
    ) {
    }

    /**
     * @return \Generator<int, PrivateProduct>
     */
    public function eligiblePrivateProducts(): \Generator
    {
        foreach ($this->csvFileReader->rows() as $row) {
            try {
                $product = $this->translator->toPrivateProduct($row);
            } catch (InvalidProductIdentity) {
                $this->setAsideRows->add(SetAsideReason::InvalidIdentity);
                continue;
            }

            if ($this->matchingEligibility->isSatisfiedBy($product)) {
                yield $product;
            }
        }
    }

    /**
     * @return \Generator<int, PublicProduct> byte offset of its row => public product
     */
    public function eligiblePublicProducts(): \Generator
    {
        foreach ($this->csvFileReader->rows() as $offset => $row) {
            try {
                $product = $this->translator->toPublicProduct($row);
            } catch (InvalidProductIdentity) {
                $this->setAsideRows->add(SetAsideReason::InvalidIdentity);
                continue;
            }

            if ($this->candidateEligibility->isSatisfiedBy($product)) {
                yield $offset => $product;
            }
        }
    }
}
