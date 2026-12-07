<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

use ProductMatching\Matching\Domain\Evidence\PairEvidence;

/**
 * Turns the evidence of a pair into a score (Strategy).
 */
interface Scorer
{
    public function score(PairEvidence $pairEvidence): Score;
}
