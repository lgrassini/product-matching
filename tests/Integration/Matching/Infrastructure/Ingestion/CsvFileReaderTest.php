<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\Ingestion\CsvFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideRows;

final class CsvFileReaderTest extends TestCase
{
    private const string PUBLIC_FIXTURE = __DIR__ . '/../../../../Fixtures/public_products.csv';

    private string $largeFile;

    protected function setUp(): void
    {
        $this->largeFile = (string) tempnam(sys_get_temp_dir(), 'public_products');
    }

    protected function tearDown(): void
    {
        unlink($this->largeFile);
    }

    public function testAFileIsStreamedRowByRowWithoutLoadingItWhole(): void
    {
        // The 14 real public rows, some with line breaks inside quoted fields, repeated 2,000 times: about 55 MB.
        [$header, $body] = explode("\r\n", (string) file_get_contents(self::PUBLIC_FIXTURE), 2);
        file_put_contents($this->largeFile, $header . "\r\n" . str_repeat($body, 2000));

        memory_reset_peak_usage();
        $memoryBefore = memory_get_usage();
        $rows = 0;
        $lastCode = '';
        foreach (new CsvFileReader($this->largeFile, new SetAsideRows())->rows() as $row) {
            ++$rows;
            $lastCode = $row['Code'];
        }

        self::assertSame(28_000, $rows);
        self::assertSame('100072', $lastCode, 'Each row is keyed by the header: the last fixture row is the second Buff neck warmer.');
        self::assertLessThan(2 * 1024 * 1024, memory_get_peak_usage() - $memoryBefore, 'Memory must not grow with the file.');
    }
}
