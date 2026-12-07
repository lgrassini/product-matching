<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * A single observed fact about a pair. Its class is its kind: one class per kind, so a new kind needs no change to existing code.
 */
interface Evidence
{
    /**
     * How much this evidence supports the pair being the same product, from 0 to 1. Null when unknown.
     */
    public function support(): ?float;
}
