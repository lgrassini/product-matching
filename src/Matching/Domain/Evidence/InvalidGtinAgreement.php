<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\Gtin;

/**
 * A GTIN agreement links two claims of the same GTIN; any other pair would be a false agreement.
 */
final class InvalidGtinAgreement extends \DomainException
{
    public static function differentGtins(Gtin $private, Gtin $public): self
    {
        return new self(sprintf('A GTIN agreement needs one GTIN on both sides, not %s and %s.', $private->value, $public->value));
    }
}
