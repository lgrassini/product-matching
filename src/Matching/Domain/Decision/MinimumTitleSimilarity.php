<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The least title similarity a less trusted GTIN agreement needs, with an agreeing brand, to become a connection,
 * from 0 to 1.
 */
final readonly class MinimumTitleSimilarity
{
    public function __construct(
        public float $value,
    ) {
        if ($value < 0.0 || $value > 1.0) {
            throw InvalidMinimumTitleSimilarity::outOfRange($value);
        }
    }
}
