<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Builder;

use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * A decided candidate for tests of what happens after the confidence policy, which only care about the public
 * product, the decision and the score. Its source is pass A and its evidence is empty.
 */
final class DecidedCandidateBuilder
{
    public static function decided(PublicProduct $publicProduct, PairDecision $decision, Score $score): DecidedCandidate
    {
        return new DecidedCandidate($publicProduct, new CandidateSource('same GTIN'), new PairEvidence(), $decision, $score);
    }
}
