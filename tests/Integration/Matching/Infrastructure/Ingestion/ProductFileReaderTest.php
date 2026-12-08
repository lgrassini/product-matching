<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateEligibility;
use ProductMatching\Matching\Domain\Product\MatchingEligibility;
use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\Ingestion\AttributesParser;
use ProductMatching\Matching\Infrastructure\Ingestion\CsvFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMapping;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMappingFile;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductTranslator;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideReason;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideRows;
use ProductMatching\Matching\Infrastructure\Ingestion\Vocabulary;
use ProductMatching\Matching\Infrastructure\Ingestion\VocabularyFile;

final class ProductFileReaderTest extends TestCase
{
    private const string PUBLIC_FIXTURE = __DIR__ . '/../../../../Fixtures/public_products.csv';

    private const string PRIVATE_FIXTURE = __DIR__ . '/../../../../Fixtures/private_products.csv';

    private const string CONFIGURATION = __DIR__ . '/../../../../../config/ingestion.php';

    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'public_products');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testRowsThatCannotBecomeProductsAreSetAsideByReasonAndTheRunContinues(): void
    {
        // Real fixture rows. The three broken ones are made up: none of the 52,266 private and 1,717,072 public sample rows
        // has a missing store or code, a wrong number of fields or invalid UTF-8.
        [$header, $merrell, $buff] = self::fixtureRows();
        $this->write($header, [
            $merrell,
            [...$merrell, 'Code' => ''],
            array_slice($merrell, 0, -1),
            [...$merrell, 'Title' => "Chaussures de randonn\xE9e"],
            $buff,
        ]);
        $setAsideRows = new SetAsideRows();
        $reader = new ProductFileReader(
            new CsvFileReader($this->file, $setAsideRows),
            new ProductTranslator(new AttributesParser(), new KeyMapping('#brand#', ['EAN' => TrustLevel::Explicit], 'EAN_FROM_REF'), new Vocabulary([], [])),
            $setAsideRows,
            new CandidateEligibility(),
            new MatchingEligibility(),
        );

        $identities = array_map(
            static fn (PublicProduct $product): ProductIdentity => $product->identity,
            iterator_to_array($reader->eligiblePublicProducts(), false),
        );

        self::assertEquals(
            [new ProductIdentity('28349', '165705', '165705-18'), new ProductIdentity('28349', '100072', '')],
            $identities,
        );
        self::assertSame(1, $setAsideRows->count(SetAsideReason::InvalidIdentity));
        self::assertSame(1, $setAsideRows->count(SetAsideReason::WrongNumberOfFields));
        self::assertSame(1, $setAsideRows->count(SetAsideReason::UnreadableEncoding));
    }

    public function testInactivePublicProductsAreNeverRead(): void
    {
        // The real public fixture, read with the shipped configuration. The three Michelin Protek Max tyres of
        // store 28843 (code 281888) have Active 0, so the eligibility rule leaves them out.
        $setAsideRows = new SetAsideRows();
        $reader = new ProductFileReader(
            new CsvFileReader(self::PUBLIC_FIXTURE, $setAsideRows),
            new ProductTranslator(new AttributesParser(), KeyMappingFile::load(self::CONFIGURATION), VocabularyFile::load(self::CONFIGURATION)),
            $setAsideRows,
            new CandidateEligibility(),
            new MatchingEligibility(),
        );

        $identities = array_map(
            static fn (PublicProduct $product): ProductIdentity => $product->identity,
            iterator_to_array($reader->eligiblePublicProducts(), false),
        );

        self::assertEquals(
            [
                new ProductIdentity('28349', '165705', '165705-18'),
                new ProductIdentity('28349', '165705', '165705-43'),
                new ProductIdentity('28349', '165705', '165705-45'),
                new ProductIdentity('28349', '108232', ''),
                new ProductIdentity('28843', '2207843', ''),
                new ProductIdentity('28510', '851886', ''),
                new ProductIdentity('28843', '2806533', '2806538.0'),
                new ProductIdentity('28843', '2094431', '2094430.0'),
                new ProductIdentity('28349', '78931', '78931-10'),
                new ProductIdentity('28349', '100044', ''),
                new ProductIdentity('28349', '100072', ''),
            ],
            $identities,
        );
    }

    public function testInactivePrivateProductsAreNeverMatched(): void
    {
        // The real private fixture: On CloudRunner 3, size 40 (code 7adcc285), has Active 0, so it is left out.
        $setAsideRows = new SetAsideRows();
        $reader = new ProductFileReader(
            new CsvFileReader(self::PRIVATE_FIXTURE, $setAsideRows),
            new ProductTranslator(new AttributesParser(), KeyMappingFile::load(self::CONFIGURATION), VocabularyFile::load(self::CONFIGURATION)),
            $setAsideRows,
            new CandidateEligibility(),
            new MatchingEligibility(),
        );

        $codes = array_map(
            static fn (PrivateProduct $product): string => $product->identity->code,
            iterator_to_array($reader->eligiblePrivateProducts(), false),
        );

        self::assertSame(['5527b8b0', '9fef62f5', 'ab21ef04', 'fc4b7cd6', '7142efc7', '8649060b', 'ec7cacf7'], $codes);
    }

    /**
     * The header, the first fixture row (a Merrell shoe) and the last one (a Buff neck warmer), read without the code under test.
     *
     * @return array{list<string>, array<string, string>, array<string, string>}
     */
    private static function fixtureRows(): array
    {
        $file = fopen(self::PUBLIC_FIXTURE, 'r');
        self::assertIsResource($file);
        $rows = [];
        while (($fields = fgetcsv($file, escape: '')) !== false) {
            $rows[] = array_map(static fn (?string $field): string => (string) $field, $fields);
        }
        fclose($file);
        $header = array_shift($rows);
        self::assertNotNull($header);
        $last = array_pop($rows);
        self::assertNotNull($last);

        return [$header, array_combine($header, $rows[0]), array_combine($header, $last)];
    }

    /**
     * @param list<string>                $header
     * @param list<array<string, string>> $rows
     */
    private function write(array $header, array $rows): void
    {
        $file = fopen($this->file, 'w');
        self::assertIsResource($file);
        fputcsv($file, $header, escape: '', eol: "\r\n");
        foreach ($rows as $row) {
            fputcsv($file, array_values($row), escape: '', eol: "\r\n");
        }
        fclose($file);
    }
}
