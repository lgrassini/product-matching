<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Builder;

use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * A decided candidate for tests of what happens after the confidence policy, which only care about the public
 * product, the decision and the score.
 */
final class DecidedCandidateBuilder
{
    public static function decided(PublicProduct $publicProduct, PairDecision $decision, Score $score): DecidedCandidate
    {
        return new DecidedCandidate($publicProduct, $decision, $score);
    }
}
