<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * What the GTINs of a pair say. Only an agreement has a trust level: the lower trust of the two claims.
 */
final readonly class GtinEvidence implements Evidence
{
    private function __construct(
        public Agreement $agreement,
        public ?TrustLevel $trustLevel,
    ) {
    }

    public static function agree(TrustLevel $trustLevel): self
    {
        return new self(Agreement::Agree, $trustLevel);
    }

    public static function conflict(): self
    {
        return new self(Agreement::Conflict, null);
    }

    public static function unknown(): self
    {
        return new self(Agreement::Unknown, null);
    }

    public function support(): ?float
    {
        return $this->agreement->support();
    }
}
