<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final class InvalidGtin extends \DomainException
{
    public static function malformed(string $value): self
    {
        return new self(sprintf(
            'GTIN "%s" is malformed: it must be at most 14 digits, with at least 8 significant digits.',
            $value,
        ));
    }

    public static function wrongCheckDigit(string $value): self
    {
        return new self(sprintf('GTIN "%s" has a wrong check digit.', $value));
    }
}
