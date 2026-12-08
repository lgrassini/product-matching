<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

final class InvalidCandidateSource extends \DomainException
{
    public static function noPass(): self
    {
        return new self('A candidate source names at least one pass.');
    }
}
