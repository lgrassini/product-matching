<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * What one piece of evidence says about a pair. Unknown is never a conflict.
 */
enum Agreement
{
    case Agree;
    case Conflict;
    case Unknown;
}
