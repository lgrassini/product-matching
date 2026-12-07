<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\CategoryComparator;
use ProductMatching\Tests\Builder\ProductBuilder;

final class CategoryComparatorTest extends TestCase
{
    #[DataProvider('categoryTags')]
    public function testCategoryOverlapIsTheSharedWordsOverAllTheWords(
        string $privateCategoryTags,
        string $publicCategoryTags,
        float $overlap,
    ): void {
        $private = ProductBuilder::aProduct()->withCategoryTags($privateCategoryTags)->buildPrivate();
        $public = ProductBuilder::aProduct()->withCategoryTags($publicCategoryTags)->buildPublic();

        $evidence = (new CategoryComparator())->compare($private, $public);

        self::assertEqualsWithDelta($overlap, $evidence->overlap, 0.0001);
    }

    /**
     * CategoryTags from the fixture. Token Jaccard, like titles (D-016).
     *
     * @return iterable<string, array{string, string, float}>
     */
    public static function categoryTags(): iterable
    {
        // Merrell MOAB 3: 2 shared words (chaussures, homme) over 6 in either
        // (plus randonnee, and the broken "randonn?e" as randonn and e, and merrell).
        yield 'the same hiking shoe in two stores' => [
            'randonnée|chaussures|chaussures homme|',
            'chaussures homme|randonn?e|merrell|',
            0.3333,
        ];
        yield 'weight training gloves filed under running' => [
            'musculation|tenues musculation - fitness|gants|',
            'running|vêtements running femme|accessoires running femme|retour|',
            0.0,
        ];
        yield 'no category tags on either side (made up)' => ['', '', 0.0];
    }
}
