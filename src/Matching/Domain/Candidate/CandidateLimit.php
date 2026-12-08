<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

/**
 * K: the most candidates one pass keeps per rival store, at least 1.
 */
final readonly class CandidateLimit
{
    public function __construct(
        public int $value,
    ) {
        if ($value < 1) {
            throw InvalidCandidateLimit::belowOne($value);
        }
    }
}
