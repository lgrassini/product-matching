<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

final class InvalidMinimumTitleSimilarity extends \DomainException
{
    public static function outOfRange(float $value): self
    {
        return new self(sprintf('Minimum title similarity %s is outside 0 to 1.', $value));
    }
}
