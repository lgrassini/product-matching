<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\Ingestion\Vocabulary;
use ProductMatching\Matching\Infrastructure\Ingestion\VocabularyFile;

final class VocabularyFileTest extends TestCase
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

    public function testTheShippedVocabularyHoldsTheAliasesFoundInTheSample(): void
    {
        // Private products spell the brand "HOKA ONE ONE" and one size "TU" (also "T U" and "T.U", which the variant
        // rules already join). Public products also say "Hoka", "Unique" and "Taille Unique".
        self::assertEquals(
            new Vocabulary(
                ['Hoka' => 'Hoka One One'],
                ['Unique' => 'TU', 'Taille Unique' => 'TU'],
            ),
            VocabularyFile::load(__DIR__ . '/../../../../../config/ingestion.php'),
        );
    }

    #[DataProvider('malformedConfigurations')]
    public function testAMalformedVocabularyIsRefused(mixed $configuration, string $mistake): void
    {
        // Otherwise a typo in the configuration file would surface as a PHP error instead of naming the mistake.
        file_put_contents($this->file, '<?php return ' . var_export($configuration, true) . ';');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage($mistake);

        VocabularyFile::load($this->file);
    }

    /**
     * Made-up mistakes in a configuration file.
     *
     * @return iterable<string, array{mixed, string}>
     */
    public static function malformedConfigurations(): iterable
    {
        yield 'not an array' => [42, 'has no vocabulary section'];
        yield 'no vocabulary section' => [['key_mapping' => []], 'has no vocabulary section'];
        yield 'no brand aliases' => [['vocabulary' => ['variant_aliases' => []]], 'needs brand_aliases and variant_aliases'];
        yield 'variant aliases not a list' => [['vocabulary' => ['brand_aliases' => [], 'variant_aliases' => 'TU']], 'needs brand_aliases and variant_aliases'];
        yield 'an alias without a spelling' => [['vocabulary' => ['brand_aliases' => ['Hoka' => null], 'variant_aliases' => []]], 'the alias Hoka needs a spelling'];
    }
}
