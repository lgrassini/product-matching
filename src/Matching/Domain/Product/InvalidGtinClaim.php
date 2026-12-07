<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final class InvalidGtinClaim extends \DomainException
{
    public static function missingProvenance(Gtin $gtin): self
    {
        return new self(sprintf('The claim for GTIN "%s" has no provenance.', $gtin->value));
    }
}
