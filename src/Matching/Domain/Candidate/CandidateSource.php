<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

/**
 * The passes that found a candidate, e.g. "same GTIN". At least one.
 */
final readonly class CandidateSource
{
    /** @var list<string> */
    public array $passes;

    public function __construct(string ...$passes)
    {
        if ($passes === []) {
            throw InvalidCandidateSource::noPass();
        }

        $this->passes = array_values($passes);
    }

    public function and(self $other): self
    {
        return new self(...$this->passes, ...$other->passes);
    }
}
