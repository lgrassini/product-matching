<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The least title similarity two public products in one store need to count as equivalent offers, from 0 to 1.
 */
final readonly class EquivalenceThreshold
{
    public function __construct(
        public float $value,
    ) {
        if ($value < 0.0 || $value > 1.0) {
            throw InvalidEquivalenceThreshold::outOfRange($value);
        }
    }
}
