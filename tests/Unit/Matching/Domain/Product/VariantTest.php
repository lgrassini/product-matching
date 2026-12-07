<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\InvalidVariant;
use ProductMatching\Matching\Domain\Product\Variant;

final class VariantTest extends TestCase
{
    #[DataProvider('spellings')]
    public function testAVariantIsNormalisedSoItsSpellingsCompareEqual(string $spelling, string $normalised): void
    {
        self::assertSame($normalised, (new Variant($spelling))->value);
    }

    /**
     * SubTitle values found in the sample data.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function spellings(): iterable
    {
        yield 'letter size' => ['XL', 'xl'];
        yield 'decimal comma (private)' => ['42,5', '42.5'];
        yield 'decimal point (public)' => ['42.5', '42.5'];
        yield 'a decimal stays apart from a whole size' => ['4.5', '4.5'];
        yield 'fraction, written as one number (private)' => ['402/3', '402/3'];
        yield 'fraction after a point (public)' => ['40.2/3', '402/3'];
        yield 'fraction after a space (public)' => ['40 2/3', '402/3'];
        yield 'one size, spaced letters (private)' => ['T U', 'tu'];
        yield 'one size, dotted letters (public)' => ['T.U', 'tu'];
        yield 'one size (private and public)' => ['TU', 'tu'];
        yield 'a range keeps its dash' => ['4 - 6', '4-6'];
        yield 'a letter size range keeps its slash (public)' => ['XS/S', 'xs/s'];
        yield 'a medium to large range (public)' => ['M/L', 'm/l'];
        yield 'a large to extra large range (public)' => ['L/XL', 'l/xl'];
        yield 'a letter size range written with a dash (19 public products)' => ['M-L', 'm/l'];
        yield 'a small to medium range written with a dash (13 public products)' => ['S-M', 's/m'];
        yield 'number and unit' => ['37 mm', '37mm'];
        yield 'scraped separators around' => ['| . | TU |', 'tu'];
    }

    #[DataProvider('spellingsOfNothing')]
    public function testAVariantWithNoLettersOrDigitsIsRejected(string $spelling): void
    {
        $this->expectException(InvalidVariant::class);

        new Variant($spelling);
    }

    /**
     * An empty SubTitle means the product has no variant; it is never a variant.
     *
     * @return iterable<string, array{string}>
     */
    public static function spellingsOfNothing(): iterable
    {
        yield 'a dash (23 public products)' => ['-'];
        yield 'scraped separators (5 public products)' => ['| | |'];
        yield 'scraped separators and a point (1 public product)' => ['| | . |'];
        yield 'empty (made up)' => [''];
        yield 'spaces (made up)' => ['   '];
    }
}
