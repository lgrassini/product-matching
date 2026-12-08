<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * What the GTINs of a pair say. Only an agreement has a trust level, the lower trust of the two claims, and keeps
 * the claims that stated the shared GTIN on each side, so a reviewer sees which keys it came from. Both claims must
 * state the same GTIN.
 */
final readonly class GtinEvidence implements Evidence
{
    private function __construct(
        public Agreement $agreement,
        public ?TrustLevel $trustLevel,
        public ?GtinClaim $privateClaim,
        public ?GtinClaim $publicClaim,
    ) {
    }

    public static function agree(GtinClaim $privateClaim, GtinClaim $publicClaim): self
    {
        if ($privateClaim->gtin->value !== $publicClaim->gtin->value) {
            throw InvalidGtinAgreement::differentGtins($privateClaim->gtin, $publicClaim->gtin);
        }

        $trustLevel = $privateClaim->trustLevel->isAtLeast($publicClaim->trustLevel) ? $publicClaim->trustLevel : $privateClaim->trustLevel;

        return new self(Agreement::Agree, $trustLevel, $privateClaim, $publicClaim);
    }

    public static function conflict(): self
    {
        return new self(Agreement::Conflict, null, null, null);
    }

    public static function unknown(): self
    {
        return new self(Agreement::Unknown, null, null, null);
    }

    public function support(): ?float
    {
        return $this->agreement->support();
    }
}
