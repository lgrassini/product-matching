<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The public data a reviewer needs to judge a match, as the public store wrote it. Display data only: matching never
 * reads it, so it is kept as written, and a missing field is empty (D-018).
 */
final readonly class ReviewSnapshot
{
    public function __construct(
        public string $title,
        public string $url,
        public string $photoUrl,
        public string $price,
        public string $currency,
    ) {
    }
}
