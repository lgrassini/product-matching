<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\CategoryTags;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\InvalidBrand;
use ProductMatching\Matching\Domain\Product\InvalidGtin;
use ProductMatching\Matching\Domain\Product\InvalidVariant;
use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TitleTokens;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Domain\Product\Variant;

/**
 * Anti-Corruption Layer: turns a raw row into a product of the Matching model, using the key mapping and the vocabulary.
 * Bad content (an invalid GTIN, brand or variant) is dropped, and the product continues without it.
 * A row without a column the translator reads is refused: the file itself is wrong, so the run must stop.
 */
final readonly class ProductTranslator
{
    private const array PRODUCT_COLUMNS = ['StoreID', 'Code', 'SubCode', 'Title', 'SubTitle', 'Attributes', 'CategoryTags'];
    private const array PUBLIC_PRODUCT_COLUMNS = [...self::PRODUCT_COLUMNS, 'Active'];
    private const array REVIEW_SNAPSHOT_COLUMNS = ['Title', 'URL', 'PhotoURL', 'Price', 'Currency'];

    public function __construct(
        private AttributesParser $attributesParser,
        private KeyMapping $keyMapping,
        private Vocabulary $vocabulary,
    ) {
    }

    /**
     * @param array<string, string> $row
     */
    public function toPublicProduct(array $row): PublicProduct
    {
        self::requireColumns($row, self::PUBLIC_PRODUCT_COLUMNS);
        [$gtinClaims, $brand, $variant] = $this->featuresOf($row);

        return new PublicProduct(
            new ProductIdentity($row['StoreID'], $row['Code'], $row['SubCode']),
            $gtinClaims,
            $brand,
            new TitleTokens($row['Title']),
            $variant,
            new CategoryTags($row['CategoryTags']),
            (int) $row['Active'] > 0,
        );
    }

    /**
     * The public data a reviewer needs, as the store wrote it. PhotoURL holds the photo's hash, URL, width, height
     * and size, joined by "=>"; only the URL is kept, or nothing if the field has another shape.
     *
     * @param array<string, string> $row
     */
    public function toReviewSnapshot(array $row): ReviewSnapshot
    {
        self::requireColumns($row, self::REVIEW_SNAPSHOT_COLUMNS);

        return new ReviewSnapshot(
            $row['Title'],
            $row['URL'],
            explode('=>', $row['PhotoURL'])[1] ?? '',
            $row['Price'],
            $row['Currency'],
        );
    }

    /**
     * @param array<string, string> $row
     */
    public function toPrivateProduct(array $row): PrivateProduct
    {
        self::requireColumns($row, self::PRODUCT_COLUMNS);
        [$gtinClaims, $brand, $variant] = $this->featuresOf($row);

        return new PrivateProduct(
            new ProductIdentity($row['StoreID'], $row['Code'], $row['SubCode']),
            $gtinClaims,
            $brand,
            new TitleTokens($row['Title']),
            $variant,
            new CategoryTags($row['CategoryTags']),
        );
    }

    /**
     * @param array<string, string> $row
     * @param list<string>          $columns
     */
    private static function requireColumns(array $row, array $columns): void
    {
        $missing = array_diff($columns, array_keys($row));
        if ($missing !== []) {
            throw new \UnexpectedValueException(sprintf('A row has no %s column.', implode(', ', $missing)));
        }
    }

    /**
     * The GTIN claims and the brand read from the Attributes column, and the variant read from SubTitle.
     * When the derived-from-REF marker is present, every GTIN of the product is derived from REF.
     *
     * @param array<string, string> $row
     *
     * @return array{GtinClaims, ?Brand, ?Variant}
     */
    private function featuresOf(array $row): array
    {
        $brand = null;
        $gtins = [];
        $derivedFromRef = false;
        foreach ($this->attributesParser->parse($row['Attributes']) as [$key, $value]) {
            try {
                if ($key === $this->keyMapping->brandKey) {
                    $brand = $this->vocabulary->brand(new Brand($value));
                } elseif ($key === $this->keyMapping->derivedFromRefMarker) {
                    $derivedFromRef = true;
                } elseif (isset($this->keyMapping->gtinTrustByKey[$key])) {
                    $gtins[] = [new Gtin($value), $this->keyMapping->gtinTrustByKey[$key], $key];
                }
            } catch (InvalidBrand | InvalidGtin) {
                // Bad content: the value is dropped and the product continues without it.
            }
        }

        $claims = array_map(
            static fn (array $gtin): GtinClaim => new GtinClaim($gtin[0], $derivedFromRef ? TrustLevel::DerivedFromRef : $gtin[1], $gtin[2]),
            $gtins,
        );

        try {
            $variant = $this->vocabulary->variant(new Variant($row['SubTitle']));
        } catch (InvalidVariant) {
            $variant = null;
        }

        return [new GtinClaims(...$claims), $brand, $variant];
    }
}
