<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * The letter sizes a variant covers, as positions from smallest to largest (… xs, s, m, l, xl …).
 * One size is a range from itself to itself.
 */
final readonly class LetterSizeRange
{
    public function __construct(
        public int $smallest,
        public int $largest,
    ) {
    }

    public function overlaps(self $other): bool
    {
        return $this->smallest <= $other->largest && $other->smallest <= $this->largest;
    }
}
