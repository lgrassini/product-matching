<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\TitleTokens;

final class TitleTokensTest extends TestCase
{
    /**
     * @param list<string> $tokens
     */
    #[DataProvider('titles')]
    public function testATitleBecomesItsDistinctNormalisedWords(string $title, array $tokens): void
    {
        self::assertSame($tokens, (new TitleTokens($title))->tokens);
    }

    /**
     * Titles from the fixture.
     *
     * @return iterable<string, array{string, list<string>}>
     */
    public static function titles(): iterable
    {
        yield 'private, accents and dashes' => [
            'Purée énergétique Poire - Pomme - Menthe',
            ['puree', 'energetique', 'poire', 'pomme', 'menthe'],
        ];
        yield 'public, slashes and a repeated word' => [
            'Purée énergétique Bio Baouw Poire/Pomme/Menthe - 90g Baouw',
            ['puree', 'energetique', 'bio', 'baouw', 'poire', 'pomme', 'menthe', '90g'],
        ];
        yield 'broken encoding is not repaired' => [
            'Baouw - Pur?e nutritionnelle bio - Poire - Pomme - Menthe',
            ['baouw', 'pur', 'e', 'nutritionnelle', 'bio', 'poire', 'pomme', 'menthe'],
        ];
        yield 'a size stays one word' => [
            'Pneu pour vélo de ville/vtc PN 700X32C PROTEK MAX RFL',
            ['pneu', 'pour', 'velo', 'de', 'ville', 'vtc', 'pn', '700x32c', 'protek', 'max', 'rfl'],
        ];
    }
}
