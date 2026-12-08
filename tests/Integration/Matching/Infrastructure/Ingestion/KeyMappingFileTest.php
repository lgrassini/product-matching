<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMapping;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMappingFile;

final class KeyMappingFileTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'ingestion');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testTheShippedKeyMappingGivesEachGtinKeyItsTrustLevel(): void
    {
        // The trust levels of the data-quality rules. EAN_INVALID and EAN-FROM-HTML are not GTIN keys, so they are ignored.
        self::assertEquals(
            new KeyMapping('#brand#', [
                'EAN' => TrustLevel::Explicit,
                'UPC' => TrustLevel::Explicit,
                'EAN_' => TrustLevel::SourceDerived,
                'GOOGLE_EAN' => TrustLevel::SourceDerived,
                'SEARCH_BOX_EAN' => TrustLevel::SourceDerived,
                'EAN_DEDUCTED' => TrustLevel::Inferred,
            ], 'EAN_FROM_REF'),
            KeyMappingFile::load(__DIR__ . '/../../../../../config/ingestion.php'),
        );
    }

    #[DataProvider('malformedConfigurations')]
    public function testAMalformedKeyMappingIsRefused(mixed $configuration, string $mistake): void
    {
        // Otherwise a typo in the configuration file would surface as a PHP error, or as a GTIN key silently ignored.
        file_put_contents($this->file, '<?php return ' . var_export($configuration, true) . ';');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage($mistake);

        KeyMappingFile::load($this->file);
    }

    /**
     * Made-up mistakes in a configuration file.
     *
     * @return iterable<string, array{mixed, string}>
     */
    public static function malformedConfigurations(): iterable
    {
        $keyMapping = ['brand_key' => '#brand#', 'gtin_trust_by_key' => ['EAN' => 'explicit'], 'derived_from_ref_marker' => 'EAN_FROM_REF'];

        yield 'not an array' => [42, 'has no key_mapping section'];
        yield 'no key_mapping section' => [['vocabulary' => []], 'has no key_mapping section'];
        yield 'no brand key' => [['key_mapping' => [...$keyMapping, 'brand_key' => null]], 'needs a brand_key'];
        yield 'GTIN keys not a list' => [['key_mapping' => [...$keyMapping, 'gtin_trust_by_key' => 'EAN']], 'needs a brand_key'];
        yield 'no derived-from-REF marker' => [['key_mapping' => [...$keyMapping, 'derived_from_ref_marker' => null]], 'needs a brand_key'];
        yield 'an unknown trust level' => [['key_mapping' => [...$keyMapping, 'gtin_trust_by_key' => ['EAN' => 'trusted']]], 'unknown trust level for EAN'];
        yield 'derived from REF given as a key trust level' => [['key_mapping' => [...$keyMapping, 'gtin_trust_by_key' => ['EAN' => 'derived-from-ref']]], 'unknown trust level for EAN'];
    }
}
