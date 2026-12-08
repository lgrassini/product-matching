<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * A public product worth comparing to a private product, with the passes that found it.
 */
final readonly class Candidate
{
    public function __construct(
        public PublicProduct $publicProduct,
        public CandidateSource $source,
    ) {
    }

    public function alsoFoundBy(CandidateSource $source): self
    {
        return new self($this->publicProduct, $this->source->and($source));
    }
}
