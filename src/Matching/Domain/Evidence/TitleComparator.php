<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * Compares the title tokens of a pair, as written, with no translation (D-017).
 */
final readonly class TitleComparator implements Comparator
{
    public function compare(PrivateProduct $private, PublicProduct $public): TitleEvidence
    {
        return new TitleEvidence($private->titleTokens->similarityTo($public->titleTokens));
    }
}
