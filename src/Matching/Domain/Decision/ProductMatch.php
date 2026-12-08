<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * A match: a connection or a suggestion linking a private product to a public product, with its decision and score.
 * Named ProductMatch because match is a PHP keyword.
 */
final readonly class ProductMatch
{
    public function __construct(
        public MatchIdentity $identity,
        public PairDecision $decision,
        public Score $score,
    ) {
    }
}
