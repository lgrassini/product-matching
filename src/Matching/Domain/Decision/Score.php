<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * How strongly the evidence supports a pair, from 0 to 1. It ranks suggestions and is compared with the minimum score.
 */
final readonly class Score
{
    public function __construct(
        public float $value,
    ) {
    }
}
