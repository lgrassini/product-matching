<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\RivalStore;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\RivalStore\RivalStoresFile;

final class RivalStoresFileTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'matching');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testTheConfigurationGivesTheRivalStoresOfEachPrivateStore(): void
    {
        // Real store IDs: private store 77210 follows 28349 and 28843. Any other private store follows the default.
        file_put_contents($this->file, '<?php return ' . var_export(['rival_stores' => ['77210' => ['28349', '28843']]], true) . ';');

        $rivalStores = RivalStoresFile::load($this->file, ['28349', '28843', '28510']);

        self::assertSame(['28349', '28843'], $rivalStores->of('77210'));
        self::assertSame(['28349', '28843', '28510'], $rivalStores->of('90001'));
    }
}
