<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMapping;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMappingFile;

final class KeyMappingFileTest extends TestCase
{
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
}
