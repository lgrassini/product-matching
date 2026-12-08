<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

final class InvalidWeights extends \DomainException
{
    public static function none(): self
    {
        return new self('The scorer needs at least one weight.');
    }

    public static function notPositive(string $kind, float $weight): self
    {
        return new self(sprintf('The weight of %s is %s; weights must be positive.', $kind, $weight));
    }
}
