<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Review;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\MissingReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\Ingestion\AttributesParser;
use ProductMatching\Matching\Infrastructure\Ingestion\CsvFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMapping;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductTranslator;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideRows;
use ProductMatching\Matching\Infrastructure\Ingestion\Vocabulary;
use ProductMatching\Matching\Infrastructure\Review\CsvReviewSnapshots;

final class CsvReviewSnapshotsTest extends TestCase
{
    private const string PUBLIC_FIXTURE = __DIR__ . '/../../../../Fixtures/public_products.csv';

    public function testTheSnapshotIsReadBackFromTheRowAtItsOffset(): void
    {
        // The real Buff Polar row of store 28349, the last row of the public fixture. Only its offset is kept.
        $offset = strpos((string) file_get_contents(self::PUBLIC_FIXTURE), "\r\n28349,100072,") + 2;
        $snapshots = new CsvReviewSnapshots(
            new CsvFileReader(self::PUBLIC_FIXTURE, new SetAsideRows()),
            new ProductTranslator(new AttributesParser(), new KeyMapping('#brand#', ['EAN' => TrustLevel::Explicit], 'EAN_FROM_REF'), new Vocabulary([], [])),
        );
        $snapshots->add(new ProductIdentity('28349', '100072', ''), $offset);

        self::assertEquals(
            new ReviewSnapshot(
                'Buff - Polar Solid Black',
                'https://www.i-run.fr/accessoires/Bonnets-Gants_c1072/Buff_m180/Buff-Polar-Solid-Black_Buff_fiche_100100.html',
                'https://photo.i-run.com/buff-polar-solid-black-accessoires-428906-1-z.jpg',
                '10.0',
                'eur',
            ),
            $snapshots->of(new ProductIdentity('28349', '100072', '')),
        );
    }

    public function testAPublicProductWithNoOffsetIsReported(): void
    {
        // Buff Polar's identity in store 28349, never added: a matched product the loader did not keep.
        $snapshots = new CsvReviewSnapshots(
            new CsvFileReader(self::PUBLIC_FIXTURE, new SetAsideRows()),
            new ProductTranslator(new AttributesParser(), new KeyMapping('#brand#', ['EAN' => TrustLevel::Explicit], 'EAN_FROM_REF'), new Vocabulary([], [])),
        );

        $this->expectException(MissingReviewSnapshot::class);
        $this->expectExceptionMessage('No review snapshot for public product ["28349","100072",""].');

        $snapshots->of(new ProductIdentity('28349', '100072', ''));
    }
}
