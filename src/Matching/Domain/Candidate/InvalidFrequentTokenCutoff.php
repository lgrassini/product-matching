<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

final class InvalidFrequentTokenCutoff extends \DomainException
{
    public static function belowOne(int $value): self
    {
        return new self(sprintf('Frequent-token cutoff %d is below 1.', $value));
    }
}
