<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * Tells the time, so the domain never reads the system clock (port).
 */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
