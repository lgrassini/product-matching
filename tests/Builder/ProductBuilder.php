<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Builder;

use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TrustLevel;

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
    ) {
    }

    public static function aProduct(): self
    {
        return new self(new ProductIdentity('store', 'code', ''), [], new Brand('brand'));
    }

    public function withGtin(string $gtin, TrustLevel $trustLevel = TrustLevel::Explicit, string $provenance = 'EAN'): self
    {
        return new self(
            $this->identity,
            [...$this->gtinClaims, new GtinClaim(new Gtin($gtin), $trustLevel, $provenance)],
            $this->brand,
        );
    }

    public function withBrand(string $brand): self
    {
        return new self($this->identity, $this->gtinClaims, new Brand($brand));
    }

    public function withoutBrand(): self
    {
        return new self($this->identity, $this->gtinClaims, null);
    }

    public function buildPrivate(): PrivateProduct
    {
        return new PrivateProduct($this->identity, new GtinClaims(...$this->gtinClaims), $this->brand);
    }

    public function buildPublic(): PublicProduct
    {
        return new PublicProduct($this->identity, new GtinClaims(...$this->gtinClaims), $this->brand);
    }
}
