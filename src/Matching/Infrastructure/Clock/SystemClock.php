<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Clock;

use ProductMatching\Matching\Domain\Decision\Clock;

/**
 * Reads the system clock, in UTC whatever the server's time zone.
 */
final readonly class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
