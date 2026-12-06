<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final class InvalidProductIdentity extends \DomainException
{
    public static function missingStore(string $code): self
    {
        return new self(sprintf('Product "%s" has no store.', $code));
    }

    public static function missingCode(string $storeId): self
    {
        return new self(sprintf('A product in store "%s" has no code.', $storeId));
    }
}
