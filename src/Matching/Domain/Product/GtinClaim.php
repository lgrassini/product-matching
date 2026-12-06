<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * A GTIN as one attribute of a product states it. The provenance (the attribute key) is kept for audit.
 */
final readonly class GtinClaim
{
    public function __construct(
        public Gtin $gtin,
        public TrustLevel $trustLevel,
        public string $provenance,
    ) {
        if (trim($provenance) === '') {
            throw InvalidGtinClaim::missingProvenance($gtin);
        }
    }
}
