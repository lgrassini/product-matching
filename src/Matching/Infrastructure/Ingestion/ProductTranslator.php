<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\CategoryTags;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\InvalidBrand;
use ProductMatching\Matching\Domain\Product\InvalidGtin;
use ProductMatching\Matching\Domain\Product\InvalidVariant;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TitleTokens;
use ProductMatching\Matching\Domain\Product\Variant;

/**
 * Anti-Corruption Layer: turns a raw row into a product of the Matching model, using the key mapping.
 * Bad content (an invalid GTIN, brand or variant) is dropped, and the product continues without it.
 */
final readonly class ProductTranslator
{
    public function __construct(
        private AttributesParser $attributesParser,
        private KeyMapping $keyMapping,
    ) {
    }

    /**
     * @param array<string, string> $row
     */
    public function toPublicProduct(array $row): PublicProduct
    {
        $brand = null;
        $claims = [];
        foreach ($this->attributesParser->parse($row['Attributes']) as [$key, $value]) {
            try {
                if ($key === $this->keyMapping->brandKey) {
                    $brand = new Brand($value);
                } elseif (isset($this->keyMapping->gtinTrustByKey[$key])) {
                    $claims[] = new GtinClaim(new Gtin($value), $this->keyMapping->gtinTrustByKey[$key], $key);
                }
            } catch (InvalidBrand | InvalidGtin) {
                // Bad content: the value is dropped and the product continues without it.
            }
        }

        try {
            $variant = new Variant($row['SubTitle']);
        } catch (InvalidVariant) {
            $variant = null;
        }

        return new PublicProduct(
            new ProductIdentity($row['StoreID'], $row['Code'], $row['SubCode']),
            new GtinClaims(...$claims),
            $brand,
            new TitleTokens($row['Title']),
            $variant,
            new CategoryTags($row['CategoryTags']),
        );
    }
}
