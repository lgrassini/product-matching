<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final class InvalidBrand extends \DomainException
{
    public static function noLettersOrDigits(string $spelling): self
    {
        return new self(sprintf('Brand "%s" has no letters or digits.', $spelling));
    }
}
