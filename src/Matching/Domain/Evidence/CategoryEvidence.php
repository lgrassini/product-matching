<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * What the category tags of a pair say: their overlap, from 0 to 1. It only adjusts the score.
 */
final readonly class CategoryEvidence implements Evidence
{
    public function __construct(
        public float $overlap,
    ) {
    }

    public function support(): float
    {
        return $this->overlap;
    }
}
