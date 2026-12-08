<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\InvalidBrand;
use ProductMatching\Matching\Domain\Product\InvalidVariant;
use ProductMatching\Matching\Domain\Product\Variant;

/**
 * The aliases the translator applies: each source spelling of a brand or a variant mapped to the model's spelling,
 * e.g. "Hoka" to "Hoka One One", or "Taille Unique" to "TU". Spellings are compared once normalised, so the case
 * or the punctuation of an alias does not matter. A spelling with no alias is kept as it is.
 * An invalid vocabulary is refused when it is loaded: an alias or a model spelling that is not a valid brand or
 * variant, or one normalised spelling with two meanings.
 */
final readonly class Vocabulary
{
    /** @var array<string, Brand> */
    private array $brands;

    /** @var array<string, Variant> */
    private array $variants;

    /**
     * @param array<string, string> $brandAliases   source spelling => model spelling
     * @param array<string, string> $variantAliases source spelling => model spelling
     */
    public function __construct(array $brandAliases, array $variantAliases)
    {
        $this->brands = self::brandsByAlias($brandAliases);
        $this->variants = self::variantsByAlias($variantAliases);
    }

    public function brand(Brand $brand): Brand
    {
        return $this->brands[$brand->value] ?? $brand;
    }

    public function variant(Variant $variant): Variant
    {
        return $this->variants[$variant->value] ?? $variant;
    }

    /**
     * @param array<string, string> $aliases
     *
     * @return array<string, Brand>
     */
    private static function brandsByAlias(array $aliases): array
    {
        $brands = [];
        foreach ($aliases as $alias => $spelling) {
            try {
                $normalisedAlias = new Brand((string) $alias)->value;
                $brand = new Brand($spelling);
            } catch (InvalidBrand $invalid) {
                throw new \UnexpectedValueException(sprintf('The brand alias "%s" => "%s" is not a brand.', $alias, $spelling), 0, $invalid);
            }
            if (isset($brands[$normalisedAlias]) && $brands[$normalisedAlias]->value !== $brand->value) {
                throw new \UnexpectedValueException(sprintf('The brand alias "%s" has two meanings.', $alias));
            }
            $brands[$normalisedAlias] = $brand;
        }

        return $brands;
    }

    /**
     * @param array<string, string> $aliases
     *
     * @return array<string, Variant>
     */
    private static function variantsByAlias(array $aliases): array
    {
        $variants = [];
        foreach ($aliases as $alias => $spelling) {
            try {
                $normalisedAlias = new Variant((string) $alias)->value;
                $variant = new Variant($spelling);
            } catch (InvalidVariant $invalid) {
                throw new \UnexpectedValueException(sprintf('The variant alias "%s" => "%s" is not a variant.', $alias, $spelling), 0, $invalid);
            }
            if (isset($variants[$normalisedAlias]) && $variants[$normalisedAlias]->value !== $variant->value) {
                throw new \UnexpectedValueException(sprintf('The variant alias "%s" has two meanings.', $alias));
            }
            $variants[$normalisedAlias] = $variant;
        }

        return $variants;
    }
}
