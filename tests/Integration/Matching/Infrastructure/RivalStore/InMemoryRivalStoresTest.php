<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\RivalStore;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\RivalStore\InMemoryRivalStores;

final class InMemoryRivalStoresTest extends TestCase
{
    public function testAPrivateStoreWithNoConfiguredRivalStoresFollowsTheDefaultOnes(): void
    {
        // Real store IDs: private store 77210 follows 28349 only. The made-up private store 90001 has no list, so it
        // follows the default: every public store in the input, here the three stores of the public fixture.
        $rivalStores = new InMemoryRivalStores(['77210' => ['28349']], ['28349', '28843', '28510']);

        self::assertSame(['28349'], $rivalStores->of('77210'));
        self::assertSame(['28349', '28843', '28510'], $rivalStores->of('90001'));
    }
}
