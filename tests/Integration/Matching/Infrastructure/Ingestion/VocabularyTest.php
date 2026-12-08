<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\Ingestion\Vocabulary;

final class VocabularyTest extends TestCase
{
    /**
     * @param array<string, string> $brandAliases
     * @param array<string, string> $variantAliases
     */
    #[DataProvider('invalidVocabularies')]
    public function testAnInvalidVocabularyIsRefusedWhenItIsLoaded(array $brandAliases, array $variantAliases): void
    {
        // Otherwise a bad model spelling throws at translation time, where it is taken for bad content and every
        // product with that alias silently loses its brand or variant.
        $this->expectException(\UnexpectedValueException::class);

        new Vocabulary($brandAliases, $variantAliases);
    }

    /**
     * Made-up mistakes in a configuration file.
     *
     * @return iterable<string, array{array<string, string>, array<string, string>}>
     */
    public static function invalidVocabularies(): iterable
    {
        yield 'a brand alias that is not a brand' => [['-' => 'Hoka One One'], []];
        yield 'a model spelling that is not a brand' => [['Hoka' => '-'], []];
        yield 'one brand spelling with two meanings' => [['Hoka' => 'Hoka One One', 'HOKA' => 'Hoka Clifton'], []];
        yield 'a variant alias that is not a variant' => [[], ['| | |' => 'TU']];
        yield 'a model spelling that is not a variant' => [[], ['Unique' => '| | |']];
        yield 'one variant spelling with two meanings' => [[], ['Unique' => 'TU', 'UNIQUE' => 'XL']];
    }
}
