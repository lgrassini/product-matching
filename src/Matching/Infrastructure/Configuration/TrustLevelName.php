<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Configuration;

use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * Reads a trust level written by name in a configuration file: explicit, source-derived or inferred.
 * Derived from REF is never written by name: only the marker on a product gives it.
 */
final class TrustLevelName
{
    public static function parse(mixed $name, string $path, string $setting): TrustLevel
    {
        return match ($name) {
            'explicit' => TrustLevel::Explicit,
            'source-derived' => TrustLevel::SourceDerived,
            'inferred' => TrustLevel::Inferred,
            default => throw new \UnexpectedValueException(sprintf('%s: unknown trust level for %s.', $path, $setting)),
        };
    }
}
