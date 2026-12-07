<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * Compares the GTINs of a pair. A shared GTIN agrees, with the lower trust of the two claims;
 * GTINs with nothing in common conflict. Without a GTIN on either side, the evidence is unknown, never a conflict.
 * Restricted circulation numbers are ignored: they neither agree nor conflict (D-014).
 */
final readonly class GtinComparator implements Comparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): GtinEvidence
    {
        $privateClaims = $private->gtinClaims->withoutRestrictedCirculationNumbers();
        $publicClaims = $public->gtinClaims->withoutRestrictedCirculationNumbers();
        if ($privateClaims->isEmpty() || $publicClaims->isEmpty()) {
            return GtinEvidence::unknown();
        }

        foreach ($privateClaims as $privateClaim) {
            foreach ($publicClaims as $publicClaim) {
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
