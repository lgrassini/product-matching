<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Specification: a public product is plausible when it shares a GTIN or a brand with at least one private product,
 * the only two ways a pass can find it (D-008). Restricted circulation numbers are left out, as pass A leaves them.
 * The loader asks it, so only plausible products are kept in the product index.
 */
final readonly class PublicProductPlausibility
{
    /**
     * @param array<string, true> $gtins  GTIN value => true
     * @param array<string, true> $brands brand value => true
     */
    private function __construct(
        private array $gtins,
        private array $brands,
    ) {
    }

    /**
     * @param iterable<PrivateProduct> $privateCatalogue
     */
    public static function of(iterable $privateCatalogue): self
    {
        $gtins = [];
        $brands = [];
        foreach ($privateCatalogue as $product) {
            foreach ($product->gtinClaims->withoutRestrictedCirculationNumbers() as $claim) {
                $gtins[$claim->gtin->value] = true;
            }
            if ($product->brand !== null) {
                $brands[$product->brand->value] = true;
            }
        }

        return new self($gtins, $brands);
    }

    public function isSatisfiedBy(PublicProduct $product): bool
    {
        if ($product->brand !== null && isset($this->brands[$product->brand->value])) {
            return true;
        }

        foreach ($product->gtinClaims->withoutRestrictedCirculationNumbers() as $claim) {
            if (isset($this->gtins[$claim->gtin->value])) {
                return true;
            }
        }

        return false;
    }
}
