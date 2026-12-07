<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * Pair evidence holds exactly one piece of evidence per kind compared.
 */
final class InvalidPairEvidence extends \DomainException
{
    /**
     * @param class-string<Evidence> $kind
     */
    public static function missingKind(string $kind): self
    {
        return new self(sprintf('This pair evidence has no %s.', $kind));
    }

    /**
     * @param class-string<Evidence> $kind
     */
    public static function duplicateKind(string $kind): self
    {
        return new self(sprintf('This pair evidence has more than one %s.', $kind));
    }
}
