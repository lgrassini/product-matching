<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * Compares the GTINs of a pair. A shared GTIN agrees, with the lower trust of the two claims;
 * GTINs with nothing in common conflict. Without a GTIN on either side, the evidence is unknown, never a conflict.
 */
final readonly class GtinComparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): GtinEvidence
    {
        if ($private->gtinClaims->isEmpty() || $public->gtinClaims->isEmpty()) {
            return GtinEvidence::unknown();
        }

        foreach ($private->gtinClaims as $privateClaim) {
            foreach ($public->gtinClaims as $publicClaim) {
                if ($privateClaim->gtin->value === $publicClaim->gtin->value) {
                    return GtinEvidence::agree(self::lowerOf($privateClaim->trustLevel, $publicClaim->trustLevel));
                }
            }
        }

        return GtinEvidence::conflict();
    }

    private static function lowerOf(TrustLevel $one, TrustLevel $other): TrustLevel
    {
        return $one->isAtLeast($other) ? $other : $one;
    }
}
