<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\Ingestion\CsvFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideReason;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideRows;

final class CsvFileReaderTest extends TestCase
{
    private const string PUBLIC_FIXTURE = __DIR__ . '/../../../../Fixtures/public_products.csv';

    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'public_products');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testAFileIsStreamedRowByRowWithoutLoadingItWhole(): void
    {
        // The 14 real public rows, some with line breaks inside quoted fields, repeated 2,000 times: about 55 MB.
        [$header, $body] = explode("\r\n", (string) file_get_contents(self::PUBLIC_FIXTURE), 2);
        file_put_contents($this->file, $header . "\r\n" . str_repeat($body, 2000));

        memory_reset_peak_usage();
        $memoryBefore = memory_get_usage();
        $rows = 0;
        $lastCode = '';
        foreach (new CsvFileReader($this->file, new SetAsideRows())->rows() as $row) {
            ++$rows;
            $lastCode = $row['Code'];
        }

        self::assertSame(28_000, $rows);
        self::assertSame('100072', $lastCode, 'Each row is keyed by the header: the last fixture row is the second Buff neck warmer.');
        self::assertLessThan(2 * 1024 * 1024, memory_get_peak_usage() - $memoryBefore, 'Memory must not grow with the file.');
    }

    public function testEachRowIsKeyedByTheByteOffsetWhereItStarts(): void
    {
        // The 14 real public rows, some with line breaks inside quoted fields. Reading the file again from each
        // offset, without the code under test, must give back that same row.
        $offsets = [];
        foreach (new CsvFileReader(self::PUBLIC_FIXTURE, new SetAsideRows())->rows() as $offset => $row) {
            $offsets[$offset] = $row['Code'];
        }

        $file = fopen(self::PUBLIC_FIXTURE, 'r');
        self::assertIsResource($file);
        $header = (array) fgetcsv($file, escape: '');
        $codeColumn = array_search('Code', $header, true);
        foreach ($offsets as $offset => $code) {
            fseek($file, $offset);
            self::assertSame($code, ((array) fgetcsv($file, escape: ''))[$codeColumn]);
        }
        fclose($file);
        self::assertCount(14, $offsets);
    }

    public function testARowWithInvalidBytesSplitAcrossTwoFieldsIsSetAside(): void
    {
        // Made up: "\xC3" ends one field and "\xA9" starts the next. Each field alone is not UTF-8,
        // but the two joined would read as "é".
        file_put_contents($this->file, "Title,SubTitle\r\nrandonn\xC3,\xA9e\r\nMoab 3,47\r\n");
        $setAsideRows = new SetAsideRows();

        $rows = iterator_to_array(new CsvFileReader($this->file, $setAsideRows)->rows(), false);

        self::assertSame([['Title' => 'Moab 3', 'SubTitle' => '47']], $rows);
        self::assertSame(1, $setAsideRows->count(SetAsideReason::UnreadableEncoding));
    }
}
