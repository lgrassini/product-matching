<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\Variant;

/**
 * The aliases the translator applies: each source spelling of a brand or a variant mapped to the model's spelling,
 * e.g. "Hoka" to "Hoka One One", or "Taille Unique" to "TU". Spellings are compared once normalised, so the case
 * or the punctuation of an alias does not matter. A spelling with no alias is kept as it is.
 */
final readonly class Vocabulary
{
    /** @var array<string, string> */
    private array $brandSpellings;

    /** @var array<string, string> */
    private array $variantSpellings;

    /**
     * @param array<string, string> $brandAliases   source spelling => model spelling
     * @param array<string, string> $variantAliases source spelling => model spelling
     */
    public function __construct(array $brandAliases, array $variantAliases)
    {
        $brandSpellings = [];
        foreach ($brandAliases as $alias => $spelling) {
            $brandSpellings[new Brand($alias)->value] = $spelling;
        }
        $variantSpellings = [];
        foreach ($variantAliases as $alias => $spelling) {
            $variantSpellings[new Variant($alias)->value] = $spelling;
        }

        $this->brandSpellings = $brandSpellings;
        $this->variantSpellings = $variantSpellings;
    }

    public function brand(Brand $brand): Brand
    {
        return isset($this->brandSpellings[$brand->value]) ? new Brand($this->brandSpellings[$brand->value]) : $brand;
    }

    public function variant(Variant $variant): Variant
    {
        return isset($this->variantSpellings[$variant->value]) ? new Variant($this->variantSpellings[$variant->value]) : $variant;
    }
}
