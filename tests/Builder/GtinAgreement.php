<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Builder;

use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * A GTIN agreement at a given trust level, for tests that only care about the level. Both sides state the real
 * Merrell MOAB 3 GTX EAN, under a key that gives that trust level (an EAN built from a REF keeps its key, EAN).
 */
final class GtinAgreement
{
    public static function at(TrustLevel $trustLevel): GtinEvidence
    {
        $claim = new GtinClaim(new Gtin('00195021856962'), $trustLevel, match ($trustLevel) {
            TrustLevel::Explicit, TrustLevel::DerivedFromRef => 'EAN',
            TrustLevel::SourceDerived => 'GOOGLE_EAN',
            TrustLevel::Inferred => 'EAN_DEDUCTED',
        });

        return GtinEvidence::agree($claim, $claim);
    }
}
