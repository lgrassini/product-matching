<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The most suggestions kept per private product across all rival stores, at least 1.
 */
final readonly class SuggestionLimit
{
    public function __construct(
        public int $value,
    ) {
        if ($value < 1) {
            throw InvalidSuggestionLimit::belowOne($value);
        }
    }
}
