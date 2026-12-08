<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Builder;

use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\CategoryTags;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TitleTokens;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Domain\Product\Variant;

/**
 * Builds products for tests, so each test sets only the features it compares.
 */
final readonly class ProductBuilder
{
    /**
     * @param list<GtinClaim> $gtinClaims
     */
    private function __construct(
        private ProductIdentity $identity,
        private array $gtinClaims,
        private ?Brand $brand,
        private TitleTokens $titleTokens,
        private ?Variant $variant,
        private CategoryTags $categoryTags,
        private bool $active,
    ) {
    }

    public static function aProduct(): self
    {
        return new self(new ProductIdentity('store', 'code', ''), [], new Brand('brand'), new TitleTokens(''), null, new CategoryTags(''), true);
    }

    public function withIdentity(string $storeId, string $code, string $subCode = ''): self
    {
        return new self(
            new ProductIdentity($storeId, $code, $subCode),
            $this->gtinClaims,
            $this->brand,
            $this->titleTokens,
            $this->variant,
            $this->categoryTags,
            $this->active,
        );
    }

    public function withGtin(string $gtin, TrustLevel $trustLevel = TrustLevel::Explicit, string $provenance = 'EAN'): self
    {
        return new self(
            $this->identity,
            [...$this->gtinClaims, new GtinClaim(new Gtin($gtin), $trustLevel, $provenance)],
            $this->brand,
            $this->titleTokens,
            $this->variant,
            $this->categoryTags,
            $this->active,
        );
    }

    public function withBrand(string $brand): self
    {
        return new self($this->identity, $this->gtinClaims, new Brand($brand), $this->titleTokens, $this->variant, $this->categoryTags, $this->active);
    }

    public function withoutBrand(): self
    {
        return new self($this->identity, $this->gtinClaims, null, $this->titleTokens, $this->variant, $this->categoryTags, $this->active);
    }

    public function withTitle(string $title): self
    {
        return new self($this->identity, $this->gtinClaims, $this->brand, new TitleTokens($title), $this->variant, $this->categoryTags, $this->active);
    }

    public function withCategoryTags(string $categoryTags): self
    {
        return new self(
            $this->identity,
            $this->gtinClaims,
            $this->brand,
            $this->titleTokens,
            $this->variant,
            new CategoryTags($categoryTags),
            $this->active,
        );
    }

    public function withVariant(string $variant): self
    {
        return new self($this->identity, $this->gtinClaims, $this->brand, $this->titleTokens, new Variant($variant), $this->categoryTags, $this->active);
    }

    public function inactive(): self
    {
        return new self($this->identity, $this->gtinClaims, $this->brand, $this->titleTokens, $this->variant, $this->categoryTags, false);
    }

    public function buildPrivate(): PrivateProduct
    {
        return new PrivateProduct(
            $this->identity,
            new GtinClaims(...$this->gtinClaims),
            $this->brand,
            $this->titleTokens,
            $this->variant,
            $this->categoryTags,
            $this->active,
        );
    }

    public function buildPublic(): PublicProduct
    {
        return new PublicProduct(
            $this->identity,
            new GtinClaims(...$this->gtinClaims),
            $this->brand,
            $this->titleTokens,
            $this->variant,
            $this->categoryTags,
            $this->active,
        );
    }
}
