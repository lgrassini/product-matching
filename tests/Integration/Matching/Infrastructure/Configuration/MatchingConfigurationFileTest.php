<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Configuration;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\MinimumTitleSimilarity;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\CategoryEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\Configuration\MatchingConfiguration;
use ProductMatching\Matching\Infrastructure\Configuration\MatchingConfigurationFile;

final class MatchingConfigurationFileTest extends TestCase
{
    public function testTheShippedConfigurationGivesEveryThresholdAndLimit(): void
    {
        // The hand-set values of the matching strategy: the equivalence threshold comes from D-012, the minimum trust
        // from the strategy's default, the rest are the values the tests use, to be checked on the sample run.
        self::assertEquals(
            new MatchingConfiguration(
                new CandidateLimit(10),
                new FrequentTokenCutoff(1000),
                [GtinEvidence::class => 4.0, BrandEvidence::class => 2.0, TitleEvidence::class => 3.0, CategoryEvidence::class => 1.0],
                new Score(0.5),
                TrustLevel::SourceDerived,
                new MinimumTitleSimilarity(0.5),
                new EquivalenceThreshold(0.8),
                new SuggestionLimit(5),
                new PolicyVersion('2026-12-08.1'),
            ),
            MatchingConfigurationFile::load(__DIR__ . '/../../../../../config/matching.php'),
        );
    }
}
