<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * What the titles of a pair say: their similarity, from 0 to 1.
 */
final readonly class TitleEvidence
{
    public function __construct(
        public float $similarity,
    ) {
    }
}
