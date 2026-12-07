<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\InvalidProductIdentity;
use ProductMatching\Matching\Domain\Product\ProductIdentity;

final class ProductIdentityTest extends TestCase
{
    #[DataProvider('incompleteIdentities')]
    public function testAnIdentityWithoutStoreOrCodeIsRejected(string $storeId, string $code): void
    {
        $this->expectException(InvalidProductIdentity::class);

        new ProductIdentity($storeId, $code, '');
    }

    /**
     * Built from the Baouw purée in store 28349 (fixture).
     *
     * @return iterable<string, array{string, string}>
     */
    public static function incompleteIdentities(): iterable
    {
        yield 'empty store' => ['', '108232'];
        yield 'blank store' => ['  ', '108232'];
        yield 'empty code' => ['28349', ''];
        yield 'blank code' => ['28349', '  '];
    }
}
