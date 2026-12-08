<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Clock;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\Clock\SystemClock;

final class SystemClockTest extends TestCase
{
    public function testItTellsTheCurrentTimeInUtc(): void
    {
        // In UTC whatever the server's time zone, so the matched-at times of runs on different servers compare.
        $before = new \DateTimeImmutable();

        $now = new SystemClock()->now();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual(new \DateTimeImmutable(), $now);
        self::assertSame('UTC', $now->getTimezone()->getName());
    }
}
