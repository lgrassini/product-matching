<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\InvalidBrand;

final class BrandTest extends TestCase
{
    #[DataProvider('spellings')]
    public function testABrandIsNormalisedSoItsSpellingsCompareEqual(string $spelling, string $normalised): void
    {
        self::assertSame($normalised, (new Brand($spelling))->value);
    }

    /**
     * Spellings of the same brand found in the sample data.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function spellings(): iterable
    {
        yield 'upper case' => ['ADIDAS', 'adidas'];
        yield 'accent' => ['Bollé', 'bolle'];
        yield 'macron' => ['Tā Energy', 'taenergy'];
        yield 'hyphen' => ['On-Running', 'onrunning'];
        yield 'upper case with a space' => ['ON RUNNING', 'onrunning'];
        yield 'hyphen before a digit' => ['Inov-8', 'inov8'];
        yield 'spaces around (made up)' => ['  Inov 8 ', 'inov8'];
        yield 'apostrophe' => ["Levi's", 'levis'];
        yield 'apostrophe and registered sign' => ["Levi's®", 'levis'];
        yield 'space inside, written as one word elsewhere' => ['Rip Curl', 'ripcurl'];
        yield 'hyphen inside a word' => ['Therm-ic', 'thermic'];
        yield 'dotted initials' => ['C.A.M.P.', 'camp'];
        yield 'ampersand' => ['Only & Sons', 'onlysons'];
        yield 'the word "and" (casing made up)' => ['Only and Sons', 'onlysons'];
    }

    #[DataProvider('spellingsOfNothing')]
    public function testABrandWithNoLettersOrDigitsIsRejected(string $spelling): void
    {
        $this->expectException(InvalidBrand::class);

        new Brand($spelling);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function spellingsOfNothing(): iterable
    {
        yield 'a dash (3 public products)' => ['-'];
        yield 'empty (made up)' => [''];
        yield 'spaces (made up)' => ['   '];
        yield 'a registered sign (made up)' => ['®'];
        yield 'an ampersand alone (made up)' => ['&'];
    }
}
