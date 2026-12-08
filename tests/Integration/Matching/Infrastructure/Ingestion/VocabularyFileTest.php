<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Infrastructure\Ingestion\Vocabulary;
use ProductMatching\Matching\Infrastructure\Ingestion\VocabularyFile;

final class VocabularyFileTest extends TestCase
{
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
}
