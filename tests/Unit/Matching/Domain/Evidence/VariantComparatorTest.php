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
     *
     * @return iterable<string, array{string, string}>
     */
    public static function differentNumbers(): iterable
    {
        yield 'whole against decimal size' => ['47', '41.5'];
        yield 'close decimal size' => ['47', '46.5'];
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
}
