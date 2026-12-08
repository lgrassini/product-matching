<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * A product in the private environment. A separate type from the public product, so the two sides of a pair are never swapped (D-005).
 * An inactive product is no longer sold by the customer.
 */
final readonly class PrivateProduct
{
    public function __construct(
        public ProductIdentity $identity,
        public GtinClaims $gtinClaims,
        public ?Brand $brand,
        public TitleTokens $titleTokens,
        public ?Variant $variant,
        public CategoryTags $categoryTags,
        public bool $active,
    ) {
    }
}
