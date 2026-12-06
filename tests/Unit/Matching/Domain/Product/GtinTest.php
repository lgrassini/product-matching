<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Gtin;

final class GtinTest extends TestCase
{
    public function testAValidEan13IsPaddedTo14Digits(): void
    {
        $gtin = new Gtin('3760267401916');

        self::assertSame('03760267401916', $gtin->value);
    }
}
