<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\RivalStore;

use PHPUnit\Framework\Attributes\DataProvider;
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

    #[DataProvider('malformedConfigurations')]
    public function testMalformedRivalStoresAreRefusedAtLoad(mixed $configuration, string $mistake): void
    {
        // Otherwise a typo would silently compare a private store with the wrong rival stores.
        file_put_contents($this->file, '<?php return ' . var_export($configuration, true) . ';');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage($mistake);

        RivalStoresFile::load($this->file, ['28349']);
    }

    /**
     * Made-up mistakes in a configuration file.
     *
     * @return iterable<string, array{mixed, string}>
     */
    public static function malformedConfigurations(): iterable
    {
        yield 'not an array' => [42, 'has no rival_stores section'];
        yield 'no rival_stores section' => [['matching' => []], 'has no rival_stores section'];
        yield 'one rival store instead of a list' => [['rival_stores' => ['77210' => '28349']], 'the rival stores of 77210 are not a list'];
        yield 'rival stores keyed by name' => [['rival_stores' => ['77210' => ['first' => '28349']]], 'the rival stores of 77210 are not a list'];
        yield 'a rival store that is not an ID' => [['rival_stores' => ['77210' => [['28349']]]], 'a rival store of 77210 is not a store ID'];
    }
}
