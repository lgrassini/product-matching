<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\Brand;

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
        yield 'macron' => ['Tā Energy', 'ta energy'];
        yield 'hyphen' => ['On-Running', 'on running'];
        yield 'upper case with a space' => ['ON RUNNING', 'on running'];
        yield 'hyphen before a digit' => ['Inov-8', 'inov 8'];
        yield 'spaces around (made up)' => ['  Inov 8 ', 'inov 8'];
    }
}
