<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * How far a GTIN can be trusted, based on its provenance. From highest to lowest.
 */
enum TrustLevel
{
    case Explicit;
    case SourceDerived;
    case Inferred;
    case DerivedFromRef;

    public function isAtLeast(self $minimum): bool
    {
        return $this->rank() >= $minimum->rank();
    }

    private function rank(): int
    {
        return match ($this) {
            self::Explicit => 4,
            self::SourceDerived => 3,
            self::Inferred => 2,
            self::DerivedFromRef => 1,
        };
    }
}
