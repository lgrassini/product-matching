<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\InvalidGtin;

final class GtinTest extends TestCase
{
    public function testAValidEan13IsPaddedTo14Digits(): void
    {
        $gtin = new Gtin('3760267401916');

        self::assertSame('03760267401916', $gtin->value);
    }

    public function testAWrongCheckDigitIsRejected(): void
    {
        $this->expectException(InvalidGtin::class);

        new Gtin('3760267401917');
    }

    #[DataProvider('malformedValues')]
    public function testAMalformedValueIsRejected(string $value): void
    {
        $this->expectException(InvalidGtin::class);
        $this->expectExceptionMessage('is malformed');

        new Gtin($value);
    }

    /**
     * Real values from the sample data, except where noted.
     *
     * @return iterable<string, array{string}>
     */
    public static function malformedValues(): iterable
    {
        yield 'HTML fragment' => ['70%">'];
        yield 'store reference with letters' => ['ROTBB1RDCERABSA'];
        yield 'digits with hyphens' => ['403-18139'];
        yield 'scientific notation' => ['6.30606E+11'];
        yield 'non-breaking space' => ["\u{a0}"];
        yield 'empty (made up)' => [''];
        yield 'fewer than 8 digits' => ['137254'];
        yield 'all zeros' => ['00000000000000'];
        yield 'fewer than 8 significant digits' => ['0000000805759'];
        yield 'more than 14 digits (made up)' => ['037602674019160'];
    }

    #[DataProvider('restrictedOrNot')]
    public function testItKnowsWhetherItIsARestrictedCirculationNumber(string $value, bool $restricted): void
    {
        self::assertSame($restricted, (new Gtin($value))->isRestrictedCirculationNumber());
    }

    /**
     * Real values from the sample data.
     *
     * @return iterable<string, array{string, bool}>
     */
    public static function restrictedOrNot(): iterable
    {
        yield 'EAN-13 starting with 2, private' => ['02050002999176', true];
        yield 'EAN-13 starting with 2, public' => ['02000000008455', true];
        yield 'UPC-12 starting with 2' => ['00200114260790', true];
        yield 'UPC-12 starting with 4' => ['00402080430027', true];
        yield 'EAN-8 starting with 2' => ['00000025061000', true];
        yield 'EAN-13' => ['03760267401916', false];
        yield 'EAN-13 book (ISBN)' => ['09782758541936', false];
        yield 'EAN-8' => ['00000073160731', false];
    }
}
