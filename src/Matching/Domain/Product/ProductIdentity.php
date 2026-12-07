<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * (StoreID, Code, SubCode): unique within a store. SubCode is part of the identity even when empty.
 */
final readonly class ProductIdentity
{
    public function __construct(
        public string $storeId,
        public string $code,
        public string $subCode,
    ) {
        if (trim($storeId) === '') {
            throw InvalidProductIdentity::missingStore($code);
        }

        if (trim($code) === '') {
            throw InvalidProductIdentity::missingCode($storeId);
        }
    }
}
