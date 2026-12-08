<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

enum PairDecisionKind
{
    case Connection;
    case Suggestion;
    case NonMatch;
}
