<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SmokeTest extends TestCase
{
    public function testTheTestSuiteRunsOnTheRequiredPhpVersion(): void
    {
        self::assertGreaterThanOrEqual(80400, PHP_VERSION_ID);
    }
}
