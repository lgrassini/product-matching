<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\VariantComparator;
use ProductMatching\Tests\Builder\ProductBuilder;

final class VariantComparatorTest extends TestCase
{
    #[DataProvider('spellingsOfTheSameVariant')]
    public function testTheSameVariantAgrees(string $privateVariant, string $publicVariant): void
    {
        $private = ProductBuilder::aProduct()->withVariant($privateVariant)->buildPrivate();
        $public = ProductBuilder::aProduct()->withVariant($publicVariant)->buildPublic();

        $evidence = (new VariantComparator())->compare($private, $public);

        self::assertSame(Agreement::Agree, $evidence->agreement);
    }

    /**
     * Private and public SubTitles from the sample data.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function spellingsOfTheSameVariant(): iterable
    {
        yield 'same size (Merrell MOAB 3 GTX, store 28349)' => ['47', '47'];
        yield 'decimal comma against point' => ['42,5', '42.5'];
        yield 'one size, spaced against dotted letters' => ['T U', 'T.U'];
    }

    #[DataProvider('differentNumbers')]
    public function testTwoDifferentNumbersConflict(string $privateVariant, string $publicVariant): void
    {
        $private = ProductBuilder::aProduct()->withVariant($privateVariant)->buildPrivate();
        $public = ProductBuilder::aProduct()->withVariant($publicVariant)->buildPublic();

        $evidence = (new VariantComparator())->compare($private, $public);

        self::assertSame(Agreement::Conflict, $evidence->agreement);
    }

    /**
     * Merrell MOAB 3 GTX: size 47 in the private catalogue, the other sizes sharing its inferred EAN in store 28349.
     * Sizes in thirds (3,817 private products, mostly adidas and Hoka): adidas Terrex Skychaser AX5 in sizes 391/3 and 402/3.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function differentNumbers(): iterable
    {
        yield 'whole against decimal size' => ['47', '41.5'];
        yield 'close decimal size' => ['47', '46.5'];
        yield 'two sizes in thirds' => ['391/3', '402/3'];
        yield 'a size in thirds against the next whole size' => ['391/3', '40'];
        yield 'a size in thirds against a distant whole size' => ['391/3', '47'];
    }

    #[DataProvider('variantsThatCannotBeCompared')]
    public function testVariantsThatCannotBeComparedAreUnknown(?string $privateVariant, ?string $publicVariant): void
    {
        $private = ProductBuilder::aProduct();
        $public = ProductBuilder::aProduct();
        if ($privateVariant !== null) {
            $private = $private->withVariant($privateVariant);
        }
        if ($publicVariant !== null) {
            $public = $public->withVariant($publicVariant);
        }

        $evidence = (new VariantComparator())->compare($private->buildPrivate(), $public->buildPublic());

        self::assertSame(Agreement::Unknown, $evidence->agreement);
    }

    /**
     * Unknown is never a conflict: a missing variant, words with no known alias, or sizes in different systems.
     * SubTitles from the sample data.
     *
     * @return iterable<string, array{?string, ?string}>
     */
    public static function variantsThatCannotBeCompared(): iterable
    {
        yield 'no variant on the public side' => ['47', null];
        yield 'no variant on the private side' => [null, '47'];
        yield 'no variant on either side' => [null, null];
        yield 'two spellings of one size, waiting for the alias table' => ['T.U', 'Taille unique'];
        yield 'a US size against an EU size' => ['8,5 US', '42'];
        yield 'a number against a letter size' => ['47', 'XL'];
    }

    #[DataProvider('differentLetterSizes')]
    public function testTwoDifferentLetterSizesConflict(string $privateVariant, string $publicVariant): void
    {
        $private = ProductBuilder::aProduct()->withVariant($privateVariant)->buildPrivate();
        $public = ProductBuilder::aProduct()->withVariant($publicVariant)->buildPublic();

        $evidence = (new VariantComparator())->compare($private, $public);

        self::assertSame(Agreement::Conflict, $evidence->agreement);
    }

    /**
     * Harbinger gloves: size XL in the private catalogue, sizes XS and L in store 28843.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function differentLetterSizes(): iterable
    {
        yield 'opposite ends' => ['XL', 'XS'];
        yield 'neighbouring sizes' => ['XL', 'L'];
    }

    #[DataProvider('letterSizeRanges')]
    public function testLetterSizeRangesConflictOnlyWhenTheyCannotOverlap(
        string $privateVariant,
        string $publicVariant,
        Agreement $agreement,
    ): void {
        $private = ProductBuilder::aProduct()->withVariant($privateVariant)->buildPrivate();
        $public = ProductBuilder::aProduct()->withVariant($publicVariant)->buildPublic();

        $evidence = (new VariantComparator())->compare($private, $public);

        self::assertSame($agreement, $evidence->agreement);
    }

    /**
     * SubTitles from the sample data: 437 private and 5,412 public products carry two letter sizes.
     * Going up (XS/S) they are a range; going down (XL/S, a size and a short leg on private leggings) they are not.
     *
     * @return iterable<string, array{string, string, Agreement}>
     */
    public static function letterSizeRanges(): iterable
    {
        yield 'disjoint ranges' => ['XS/S', 'L/XL', Agreement::Conflict];
        yield 'a size outside the range' => ['XS/S', 'XL', Agreement::Conflict];
        yield 'overlapping ranges' => ['M/L', 'L/XL', Agreement::Unknown];
        yield 'a size inside the range' => ['L/XL', 'XL', Agreement::Unknown];
        yield 'a size and a leg length, not a range' => ['XL/S', 'M', Agreement::Unknown];
        yield 'a size written with a digit (683 private 3XL)' => ['3XL', 'XL', Agreement::Conflict];
        yield 'one size, with a digit or with x\'s' => ['2XL', 'XXL', Agreement::Unknown];
        yield 'a size inside a range written with a digit (27 public XXL/3XL)' => ['3XL', 'XXL/3XL', Agreement::Unknown];
    }
}
