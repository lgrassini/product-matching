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

    /**
     * How much this agreement supports the pair being the same product: agree 1, conflict 0, unknown nothing.
     */
    public function support(): ?float
    {
        return match ($this) {
            self::Agree => 1.0,
            self::Conflict => 0.0,
            self::Unknown => null,
        };
    }
}
