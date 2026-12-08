<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

/**
 * The most public products of one brand in one store a title token may be found in before pass B skips it, at least 1.
 */
final readonly class FrequentTokenCutoff
{
    public function __construct(
        public int $value,
    ) {
        if ($value < 1) {
            throw InvalidFrequentTokenCutoff::belowOne($value);
        }
    }
}
