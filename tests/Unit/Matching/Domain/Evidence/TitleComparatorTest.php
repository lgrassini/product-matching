<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\TitleComparator;
use ProductMatching\Tests\Builder\ProductBuilder;

final class TitleComparatorTest extends TestCase
{
    #[DataProvider('titles')]
    public function testTitleSimilarityIsTheSharedWordsOverAllTheWords(
        string $privateTitle,
        string $publicTitle,
        float $similarity,
    ): void {
        $private = ProductBuilder::aProduct()->withTitle($privateTitle)->buildPrivate();
        $public = ProductBuilder::aProduct()->withTitle($publicTitle)->buildPublic();

        $evidence = (new TitleComparator())->compare($private, $public);

        self::assertSame($similarity, $evidence->similarity);
    }

    /**
     * Titles from the fixture. Token Jaccard: distinct words in both titles over distinct words in either (D-016).
     *
     * @return iterable<string, array{string, string, float}>
     */
    public static function titles(): iterable
    {
        // 5 shared words (puree, energetique, poire, pomme, menthe) over 8 in either (plus bio, baouw, 90g).
        yield 'the same purée, the public title has more words' => [
            'Purée énergétique Poire - Pomme - Menthe',
            'Purée énergétique Bio Baouw Poire/Pomme/Menthe - 90g Baouw',
            0.625,
        ];
        yield 'no shared word' => [
            'Gants de musculation adulte Pro 2.0 Noir',
            'Purée énergétique Poire - Pomme - Menthe',
            0.0,
        ];
        yield 'no words on either side (made up)' => ['', '', 0.0];
    }
}
