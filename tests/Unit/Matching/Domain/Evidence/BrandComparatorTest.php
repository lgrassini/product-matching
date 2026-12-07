<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Evidence;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Evidence\Agreement;
use ProductMatching\Matching\Domain\Evidence\BrandComparator;
use ProductMatching\Tests\Builder\ProductBuilder;

final class BrandComparatorTest extends TestCase
{
    #[DataProvider('spellingsOfTheSameBrand')]
    public function testTheSameBrandAgrees(string $privateBrand, string $publicBrand): void
    {
        $private = ProductBuilder::aProduct()->withBrand($privateBrand)->buildPrivate();
        $public = ProductBuilder::aProduct()->withBrand($publicBrand)->buildPublic();

        $evidence = (new BrandComparator())->compare($private, $public);

        self::assertSame(Agreement::Agree, $evidence->agreement);
    }

    /**
     * Private and public spellings of the same brand found in the sample data.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function spellingsOfTheSameBrand(): iterable
    {
        yield 'case (Merrell MOAB 3 GTX, store 28349)' => ['MERRELL', 'Merrell'];
        yield 'accent (386 public products write Bollé)' => ['BOLLE', 'Bollé'];
    }

    #[DataProvider('differentBrands')]
    public function testADifferentBrandConflicts(string $privateBrand, string $publicBrand): void
    {
        $private = ProductBuilder::aProduct()->withBrand($privateBrand)->buildPrivate();
        $public = ProductBuilder::aProduct()->withBrand($publicBrand)->buildPublic();

        $evidence = (new BrandComparator())->compare($private, $public);

        self::assertSame(Agreement::Conflict, $evidence->agreement);
    }

    /**
     * Private and public brands from the sample data.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function differentBrands(): iterable
    {
        yield 'nothing in common (Harbinger gloves, Merrell shoe in store 28349)' => ['HARBINGER', 'Merrell'];
        yield 'one brand spelled at the start of the other, but not as a whole word' => ['ONLY', 'ON'];
    }

    /**
     * Buff Coolnet socks in store 28843 have no #brand# attribute, like about one public product in five.
     */
    public function testAProductWithoutABrandIsUnknown(): void
    {
        $private = ProductBuilder::aProduct()->withBrand('BUFF')->buildPrivate();
        $public = ProductBuilder::aProduct()->withoutBrand()->buildPublic();

        $evidence = (new BrandComparator())->compare($private, $public);

        self::assertSame(Agreement::Unknown, $evidence->agreement);
    }

    #[DataProvider('subBrands')]
    public function testASubBrandIsUnknownNotAConflict(string $privateBrand, string $publicBrand): void
    {
        $private = ProductBuilder::aProduct()->withBrand($privateBrand)->buildPrivate();
        $public = ProductBuilder::aProduct()->withBrand($publicBrand)->buildPublic();

        $evidence = (new BrandComparator())->compare($private, $public);

        self::assertSame(Agreement::Unknown, $evidence->agreement);
    }

    /**
     * Private and public brands from the sample data, the sub-brand on either side.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function subBrands(): iterable
    {
        yield 'shorter public brand (12,577 public Hoka)' => ['HOKA ONE ONE', 'Hoka'];
        yield 'public sub-brand (21,625 public adidas Performance)' => ['ADIDAS', 'adidas Performance'];
        yield 'one-word public brand (4,769 public ON)' => ['ON RUNNING', 'ON'];
        yield 'public sub-brand (4,140 public Brooks Running)' => ['BROOKS', 'Brooks Running'];
        yield 'another company sharing the first word, unknown on purpose (1 public Brooks Brothers)' => ['BROOKS', 'Brooks Brothers'];
    }
}
