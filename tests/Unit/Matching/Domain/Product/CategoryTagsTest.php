<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\CategoryTags;

final class CategoryTagsTest extends TestCase
{
    /**
     * @param list<string> $tokens
     */
    #[DataProvider('categoryTags')]
    public function testCategoryTagsKeepTheDistinctNormalisedWordsOfEveryTag(string $categoryTags, array $tokens): void
    {
        self::assertSame($tokens, (new CategoryTags($categoryTags))->tokens);
    }

    /**
     * CategoryTags values from the fixtures: two stores label the same tyres differently.
     *
     * @return iterable<string, array{string, list<string>}>
     */
    public static function categoryTags(): iterable
    {
        yield 'private' => [
            'cycle|pièces détachées|pneus et roues|pneus|pneus vtc|',
            ['cycle', 'pieces', 'detachees', 'pneus', 'et', 'roues', 'vtc'],
        ];
        yield 'public, commas inside a tag' => [
            'ville|pièces, composants|pneus, roues, chambres à air|retour|',
            ['ville', 'pieces', 'composants', 'pneus', 'roues', 'chambres', 'a', 'air', 'retour'],
        ];
    }
}
