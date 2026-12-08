<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Double;

use ProductMatching\Matching\Domain\Decision\Clock;

/**
 * A clock that always tells the same time, so tests can check timestamps.
 */
final readonly class FrozenClock implements Clock
{
    public function __construct(
        private \DateTimeImmutable $now,
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
