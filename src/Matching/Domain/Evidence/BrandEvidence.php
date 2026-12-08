<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * What the brands of a pair say.
 */
final readonly class BrandEvidence implements Evidence
{
    private function __construct(
        public Agreement $agreement,
    ) {
    }

    public static function agree(): self
    {
        return new self(Agreement::Agree);
    }

    public static function unknown(): self
    {
        return new self(Agreement::Unknown);
    }

    public static function conflict(): self
    {
        return new self(Agreement::Conflict);
    }

    public function support(): ?float
    {
        return $this->agreement->support();
    }
}
