<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

/**
 * Reads a CSV file with a header line, one row at a time, so memory never grows with the file.
 * Quoted fields may hold commas and line breaks. Backslashes are plain characters, not escapes.
 * A row that cannot be read (a wrong number of fields, or text that is not UTF-8) is set aside, and reading continues.
 * Each row is keyed by the byte offset where it starts, so it can be read again later without keeping it.
 */
final readonly class CsvFileReader
{
    public function __construct(
        private string $path,
        private SetAsideRows $setAsideRows,
    ) {
    }

    /**
     * @return \Generator<int, array<string, string>> byte offset => row
     */
    public function rows(): \Generator
    {
        $file = @fopen($this->path, 'r'); // The failure is reported by the exception below, not by a PHP warning.
        if ($file === false) {
            throw new \RuntimeException(sprintf('Cannot open %s.', $this->path));
        }

        try {
            $header = $this->fields($file);
            while ($header !== null && ($offset = ftell($file)) !== false && ($fields = $this->fields($file)) !== null) {
                if (count($fields) !== count($header)) {
                    $this->setAsideRows->add(SetAsideReason::WrongNumberOfFields);
                } elseif (!mb_check_encoding($fields, 'UTF-8')) {
                    $this->setAsideRows->add(SetAsideReason::UnreadableEncoding);
                } else {
                    yield $offset => array_combine($header, $fields);
                }
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * The row that starts at a byte offset given by rows(), keyed by the header.
     *
     * @return array<string, string>
     */
    public function rowAt(int $offset): array
    {
        $file = @fopen($this->path, 'r'); // The failure is reported by the exception below, not by a PHP warning.
        if ($file === false) {
            throw new \RuntimeException(sprintf('Cannot open %s.', $this->path));
        }

        try {
            $header = $this->fields($file) ?? [];
            fseek($file, $offset);

            return array_combine($header, $this->fields($file) ?? []);
        } finally {
            fclose($file);
        }
    }

    /**
     * @param resource $file
     *
     * @return list<string>|null
     */
    private function fields($file): ?array
    {
        $fields = fgetcsv($file, escape: '');
        if ($fields === false) {
            return null;
        }

        return array_map(static fn (?string $field): string => (string) $field, $fields);
    }
}
