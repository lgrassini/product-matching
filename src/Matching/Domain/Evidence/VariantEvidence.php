<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * What the variants of a pair say.
 */
final readonly class VariantEvidence implements Evidence
{
    private function __construct(
        public Agreement $agreement,
    ) {
    }

    public static function agree(): self
    {
        return new self(Agreement::Agree);
    }

    public static function conflict(): self
    {
        return new self(Agreement::Conflict);
    }

    public static function unknown(): self
    {
        return new self(Agreement::Unknown);
    }

    public function support(): ?float
    {
        return $this->agreement->support();
    }
}
