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

    /**
     * Harbinger gloves in the private catalogue against a Merrell shoe in store 28349.
     */
    public function testADifferentBrandConflicts(): void
    {
        $private = ProductBuilder::aProduct()->withBrand('HARBINGER')->buildPrivate();
        $public = ProductBuilder::aProduct()->withBrand('Merrell')->buildPublic();

        $evidence = (new BrandComparator())->compare($private, $public);

        self::assertSame(Agreement::Conflict, $evidence->agreement);
    }
}
